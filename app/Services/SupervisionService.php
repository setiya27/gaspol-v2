<?php

namespace App\Services;

use App\Enums\ConsultationStatus;
use App\Enums\FollowUpStatus;
use App\Models\Consultation;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Models\SupervisionLog;
use App\Models\User;
use App\Notifications\GaspolActivityNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupervisionService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly DocumentStorageService $documentStorageService,
    ) {}

    /**
     * @param  array{scheduled_at: string, mode: string, location_or_link: string, topic: string}  $data
     */
    public function proposeConsultation(Participant $participant, Lecturer $lecturer, array $data, User $actor): Consultation
    {
        $isAssigned = $participant->activeSupervisorAssignments()
            ->where('lecturer_id', $lecturer->id)
            ->exists();

        if (! $isAssigned) {
            throw ValidationException::withMessages([
                'lecturer_id' => 'Dosen yang dipilih bukan pembimbing aktif peserta ini.',
            ]);
        }

        return DB::transaction(function () use ($participant, $lecturer, $data, $actor): Consultation {
            $consultation = Consultation::query()->create([
                'participant_id' => $participant->id,
                'lecturer_id' => $lecturer->id,
                'proposed_by' => $actor->id,
                'scheduled_at' => $data['scheduled_at'],
                'mode' => $data['mode'],
                'location_or_link' => $data['location_or_link'],
                'topic' => $data['topic'],
                'status' => ConsultationStatus::Requested,
            ]);

            $this->auditLogService->record(
                action: 'consultation.proposed',
                module: 'supervision',
                auditable: $consultation,
                newValues: [
                    'participant_id' => $participant->id,
                    'lecturer_id' => $lecturer->id,
                    'scheduled_at' => $consultation->scheduled_at?->toIso8601String(),
                    'topic' => $consultation->topic,
                ],
                description: "Usulan jadwal konsultasi '{$consultation->topic}' diajukan oleh {$actor->name}.",
                actor: $actor,
            );

            $lecturer->user?->notify(new GaspolActivityNotification(
                title: 'Usulan Jadwal Konsultasi Baru',
                message: "{$actor->name} mengajukan jadwal konsultasi: {$consultation->topic}.",
                category: 'consultation',
                actionUrl: route('consultations.index'),
            ));

            return $consultation;
        });
    }

    /**
     * @param  array{status: string, scheduled_at?: ?string, reschedule_reason?: ?string, lecturer_notes?: ?string}  $data
     */
    public function respondConsultation(Consultation $consultation, array $data, User $actor): Consultation
    {
        return DB::transaction(function () use ($consultation, $data, $actor): Consultation {
            $oldStatus = $consultation->status->value;
            $newStatus = ConsultationStatus::from($data['status']);

            $payload = [
                'status' => $newStatus,
                'lecturer_notes' => $data['lecturer_notes'] ?? $consultation->lecturer_notes,
            ];

            if ($newStatus === ConsultationStatus::Rescheduled) {
                if (! empty($data['scheduled_at'])) {
                    $payload['scheduled_at'] = $data['scheduled_at'];
                }
                $payload['reschedule_reason'] = $data['reschedule_reason'] ?? null;
            }

            $consultation->update($payload);

            $this->auditLogService->record(
                action: 'consultation.responded',
                module: 'supervision',
                auditable: $consultation,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $newStatus->value,
                    'scheduled_at' => $consultation->scheduled_at?->toIso8601String(),
                    'reschedule_reason' => $consultation->reschedule_reason,
                ],
                description: "Jadwal konsultasi #{$consultation->id} diubah menjadi {$newStatus->label()} oleh {$actor->name}.",
                actor: $actor,
            );

            $consultation->participant?->student?->user?->notify(new GaspolActivityNotification(
                title: "Jadwal Konsultasi: {$newStatus->label()}",
                message: "Jadwal konsultasi '{$consultation->topic}' telah diperbarui menjadi {$newStatus->label()} oleh {$actor->name}.",
                category: 'consultation',
                actionUrl: route('consultations.index'),
            ));

            return $consultation->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createLog(Participant $participant, Lecturer $lecturer, array $data, User $actor): SupervisionLog
    {
        return DB::transaction(function () use ($participant, $lecturer, $data, $actor): SupervisionLog {
            $log = SupervisionLog::query()->create([
                'participant_id' => $participant->id,
                'lecturer_id' => $lecturer->id,
                'consultation_id' => $data['consultation_id'] ?? null,
                'consultation_date' => $data['consultation_date'],
                'media_or_location' => $data['media_or_location'],
                'topic' => $data['topic'],
                'supervisor_notes' => $data['supervisor_notes'],
                'action_items' => $data['action_items'],
                'target_completion_date' => $data['target_completion_date'] ?? null,
                'follow_up_status' => FollowUpStatus::from($data['follow_up_status'] ?? FollowUpStatus::Pending->value),
                'created_by' => $actor->id,
            ]);

            if (! empty($data['consultation_id'])) {
                Consultation::query()
                    ->where('id', $data['consultation_id'])
                    ->where('participant_id', $participant->id)
                    ->update(['status' => ConsultationStatus::Completed->value]);
            }

            $participant->update(['last_progress_at' => now()]);

            $this->auditLogService->record(
                action: 'supervision_log.created',
                module: 'supervision',
                auditable: $log,
                newValues: [
                    'participant_id' => $participant->id,
                    'topic' => $log->topic,
                    'follow_up_status' => $log->follow_up_status->value,
                ],
                description: "Catatan bimbingan '{$log->topic}' dicatat oleh {$actor->name}.",
                actor: $actor,
            );

            $participant->student?->user?->notify(new GaspolActivityNotification(
                title: 'Catatan Bimbingan Baru Tersedia',
                message: "{$actor->name} menambahkan catatan bimbingan '{$log->topic}' pada logbook Anda.",
                category: 'supervision',
                actionUrl: route('supervision-logs.index'),
            ));

            return $log;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateLog(SupervisionLog $log, array $data, User $actor): SupervisionLog
    {
        return DB::transaction(function () use ($log, $data, $actor): SupervisionLog {
            $oldStatus = $log->follow_up_status->value;

            $log->update([
                'consultation_date' => $data['consultation_date'],
                'media_or_location' => $data['media_or_location'],
                'topic' => $data['topic'],
                'supervisor_notes' => $data['supervisor_notes'],
                'action_items' => $data['action_items'],
                'target_completion_date' => $data['target_completion_date'] ?? null,
                'follow_up_status' => FollowUpStatus::from($data['follow_up_status']),
            ]);

            $log->participant?->update(['last_progress_at' => now()]);

            $this->auditLogService->record(
                action: 'supervision_log.updated',
                module: 'supervision',
                auditable: $log,
                oldValues: ['follow_up_status' => $oldStatus],
                newValues: ['follow_up_status' => $log->follow_up_status->value],
                description: "Catatan bimbingan #{$log->id} diperbarui oleh {$actor->name}.",
                actor: $actor,
            );

            return $log->fresh();
        });
    }

    /**
     * @param  array{student_follow_up_note: string, follow_up_status: string, document_title?: ?string, external_url?: ?string}  $data
     */
    public function submitStudentFollowUp(
        SupervisionLog $log,
        array $data,
        ?UploadedFile $manuscriptFile,
        User $actor,
    ): SupervisionLog {
        return DB::transaction(function () use ($log, $data, $manuscriptFile, $actor): SupervisionLog {
            $oldStatus = $log->follow_up_status->value;

            $log->update([
                'student_follow_up_note' => $data['student_follow_up_note'],
                'follow_up_status' => FollowUpStatus::from($data['follow_up_status']),
            ]);

            $docTitle = trim((string) ($data['document_title'] ?? '')) ?: ("Revisi Naskah — {$log->topic}");

            if ($manuscriptFile) {
                $this->documentStorageService->storeUploadedFile(
                    file: $manuscriptFile,
                    documentable: $log,
                    category: 'manuscript',
                    title: $docTitle,
                    uploader: $actor,
                    participant: $log->participant,
                    notes: $data['student_follow_up_note'],
                );
            } elseif (! empty($data['external_url'])) {
                $this->documentStorageService->storeExternalLink(
                    externalUrl: $data['external_url'],
                    documentable: $log,
                    category: 'manuscript',
                    title: $docTitle,
                    uploader: $actor,
                    participant: $log->participant,
                    notes: $data['student_follow_up_note'],
                );
            }

            $log->participant?->update(['last_progress_at' => now()]);

            $this->auditLogService->record(
                action: 'supervision_log.follow_up_submitted',
                module: 'supervision',
                auditable: $log,
                oldValues: ['follow_up_status' => $oldStatus],
                newValues: [
                    'follow_up_status' => $log->follow_up_status->value,
                    'has_manuscript_upload' => $manuscriptFile !== null,
                    'has_external_url' => ! empty($data['external_url']),
                ],
                description: "Mahasiswa {$actor->name} melaporkan tindak lanjut bimbingan #{$log->id}.",
                actor: $actor,
            );

            return $log->fresh(['documents']);
        });
    }
}
