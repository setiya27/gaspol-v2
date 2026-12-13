<?php

namespace App\Services;

use App\Enums\ParticipantStatus;
use App\Enums\ReadinessStatus;
use App\Models\Participant;
use App\Models\Publication;
use App\Models\ReadinessChecklist;
use App\Models\ReadinessItem;
use App\Models\ReadinessTemplate;
use App\Models\User;
use App\Notifications\GaspolActivityNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReadinessService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly DocumentStorageService $documentStorageService,
    ) {}

    public function initializeChecklist(
        Participant $participant,
        ReadinessTemplate $template,
        ?Publication $publication,
        User $actor,
    ): ReadinessChecklist {
        if (! $template->is_active) {
            throw ValidationException::withMessages([
                'template_id' => 'Template checklist yang dipilih tidak aktif.',
            ]);
        }

        if ($publication && $publication->participant_id !== $participant->id) {
            throw ValidationException::withMessages([
                'publication_id' => 'Artikel/publikasi tidak dimiliki oleh peserta yang dipilih.',
            ]);
        }

        return DB::transaction(function () use ($participant, $template, $publication, $actor): ReadinessChecklist {
            $checklist = ReadinessChecklist::query()->create([
                'participant_id' => $participant->id,
                'publication_id' => $publication?->id,
                'template_id' => $template->id,
                'status' => ReadinessStatus::NotEvaluated,
            ]);

            $template->loadMissing('items');
            foreach ($template->items as $tplItem) {
                ReadinessItem::query()->create([
                    'readiness_checklist_id' => $checklist->id,
                    'template_item_id' => $tplItem->id,
                    'item_code_snapshot' => $tplItem->code,
                    'item_label_snapshot' => $tplItem->label,
                    'item_description_snapshot' => $tplItem->description,
                    'is_required_snapshot' => $tplItem->is_required,
                    'sort_order' => $tplItem->sort_order,
                    'is_fulfilled' => false,
                ]);
            }

            $this->auditLogService->record(
                action: 'readiness.initialized',
                module: 'readiness',
                auditable: $checklist,
                newValues: [
                    'participant_id' => $participant->id,
                    'template_code' => $template->code,
                    'policy_reference' => $template->policy_reference,
                ],
                description: "Checklist kesiapan rekognisi internal peserta #{$participant->id} diinisialisasi menggunakan {$template->code} ({$template->policy_reference}).",
                actor: $actor,
            );

            return $checklist->load('items');
        });
    }

    public function submitItemEvidence(
        ReadinessItem $item,
        ?string $note,
        ?UploadedFile $file,
        ?string $externalUrl,
        User $actor,
    ): ReadinessItem {
        return DB::transaction(function () use ($item, $note, $file, $externalUrl, $actor): ReadinessItem {
            $checklist = $item->checklist;
            $docVersion = null;

            if ($file) {
                $docVersion = $this->documentStorageService->storeUploadedFile(
                    file: $file,
                    documentable: $item,
                    category: 'readiness_evidence',
                    title: "{$item->item_code_snapshot} — {$item->item_label_snapshot}",
                    uploader: $actor,
                    participant: $checklist->participant,
                    notes: $note,
                );
            } elseif (! empty($externalUrl)) {
                $docVersion = $this->documentStorageService->storeExternalLink(
                    externalUrl: $externalUrl,
                    documentable: $item,
                    category: 'readiness_evidence',
                    title: "{$item->item_code_snapshot} — {$item->item_label_snapshot}",
                    uploader: $actor,
                    participant: $checklist->participant,
                    notes: $note,
                );
            }

            $item->update([
                'student_evidence_note' => $note ?? $item->student_evidence_note,
                'document_version_id' => $docVersion?->id ?? $item->document_version_id,
            ]);

            $checklist->participant?->update(['last_progress_at' => now()]);

            $this->auditLogService->record(
                action: 'readiness.evidence_submitted',
                module: 'readiness',
                auditable: $item,
                newValues: [
                    'item_code' => $item->item_code_snapshot,
                    'has_file' => $file !== null,
                    'has_external_url' => ! empty($externalUrl),
                ],
                description: "Bukti kelengkapan {$item->item_code_snapshot} pada checklist #{$checklist->id} diperbarui oleh {$actor->name}.",
                actor: $actor,
            );

            return $item->fresh(['documentVersion']);
        });
    }

    /**
     * @param  array<int, array{id: int, is_fulfilled: bool, reviewer_note?: ?string}>  $itemsInput
     */
    public function evaluateChecklist(
        ReadinessChecklist $checklist,
        array $itemsInput,
        ReadinessStatus $status,
        ?string $recommendationNotes,
        User $actor,
    ): ReadinessChecklist {
        return DB::transaction(function () use ($checklist, $itemsInput, $status, $recommendationNotes, $actor): ReadinessChecklist {
            $oldStatus = $checklist->status->value;
            $indexed = collect($itemsInput)->keyBy('id');

            $checklist->load('items');
            foreach ($checklist->items as $item) {
                $entry = $indexed->get($item->id);
                if ($entry === null) {
                    continue;
                }

                $item->update([
                    'is_fulfilled' => (bool) $entry['is_fulfilled'],
                    'reviewer_note' => $entry['reviewer_note'] ?? null,
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                ]);
            }

            $checklist->refresh()->load('items');

            if ($status === ReadinessStatus::ReadyToApply) {
                $unfulfilledRequired = $checklist->items
                    ->filter(static fn (ReadinessItem $it): bool => $it->is_required_snapshot && ! $it->is_fulfilled);

                if ($unfulfilledRequired->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'status' => 'Seluruh butir wajib harus terpenuhi sebelum menetapkan status Siap Mengajukan secara internal.',
                    ]);
                }
            }

            $checklist->update([
                'status' => $status,
                'recommendation_notes' => $recommendationNotes,
                'evaluated_by' => $actor->id,
                'evaluated_at' => now(),
            ]);

            if ($status === ReadinessStatus::ReadyToApply) {
                $checklist->participant?->update([
                    'status' => ParticipantStatus::ReadyForRecognition,
                    'last_progress_at' => now(),
                ]);
            } elseif ($status === ReadinessStatus::Completed) {
                $checklist->participant?->update([
                    'status' => ParticipantStatus::Completed,
                    'completed_at' => now(),
                    'last_progress_at' => now(),
                ]);
            }

            $this->auditLogService->record(
                action: 'readiness.evaluated',
                module: 'readiness',
                auditable: $checklist,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $status->value,
                    'recommendation_notes' => $recommendationNotes,
                ],
                description: "Checklist kesiapan #{$checklist->id} dievaluasi oleh {$actor->name} dengan status internal: {$status->label()}.",
                actor: $actor,
            );

            $checklist->participant?->student?->user?->notify(new GaspolActivityNotification(
                title: "Evaluasi Kesiapan Rekognisi: {$status->label()}",
                message: $status === ReadinessStatus::ReadyToApply
                    ? 'Anda dinyatakan Siap Mengajukan secara internal Prodi. Silakan lanjutkan pengajuan formal melalui portal MBKM UNIMMA (https://mbkm.unimma.ac.id/).'
                    : "Hasil evaluasi checklist kesiapan Anda: {$status->label()}. Silakan tinjau catatan perbaikan.",
                category: 'readiness',
                actionUrl: route('readiness.index'),
            ));

            return $checklist->fresh(['items', 'evaluator']);
        });
    }

    public function reportMbkmSubmission(
        ReadinessChecklist $checklist,
        ?string $reportedAt,
        ?string $notes,
        User $actor,
    ): ReadinessChecklist {
        if (! in_array($checklist->status, [ReadinessStatus::ReadyToApply, ReadinessStatus::ReportedToMbkm], true)) {
            throw ValidationException::withMessages([
                'mbkm_notes' => 'Pelaporan monitoring pengajuan ke MBKM UNIMMA hanya dapat dicatat setelah peserta dinyatakan Siap Mengajukan secara internal.',
            ]);
        }

        return DB::transaction(function () use ($checklist, $reportedAt, $notes, $actor): ReadinessChecklist {
            $oldStatus = $checklist->status->value;
            $timestamp = $reportedAt ?: now();

            $checklist->update([
                'status' => ReadinessStatus::ReportedToMbkm,
                'mbkm_reported_at' => $timestamp,
                'mbkm_notes' => $notes,
            ]);

            $checklist->participant?->update([
                'status' => ParticipantStatus::MbkmReported,
                'mbkm_reported_at' => $timestamp,
                'mbkm_report_note' => $notes,
                'last_progress_at' => now(),
            ]);

            $this->auditLogService->record(
                action: 'readiness.mbkm_reported',
                module: 'readiness',
                auditable: $checklist,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => ReadinessStatus::ReportedToMbkm->value,
                    'mbkm_reported_at' => (string) $timestamp,
                    'mbkm_notes' => $notes,
                ],
                description: "Informasi monitoring internal: pengajuan ke MBKM UNIMMA dilaporkan untuk checklist #{$checklist->id} oleh {$actor->name}.",
                actor: $actor,
            );

            return $checklist->fresh();
        });
    }
}
