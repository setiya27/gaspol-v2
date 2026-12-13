<?php

namespace App\Services;

use App\Models\DocumentVersion;
use App\Models\Participant;
use App\Models\Publication;
use App\Models\PublicationStatus;
use App\Models\PublicationStatusHistory;
use App\Models\ResearchProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PublicationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly DocumentStorageService $documentStorageService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertResearchProfile(Participant $participant, array $data, User $actor): ResearchProfile
    {
        return DB::transaction(function () use ($participant, $data, $actor): ResearchProfile {
            $profile = ResearchProfile::query()->updateOrCreate(
                ['participant_id' => $participant->id],
                [
                    'research_topic' => $data['research_topic'],
                    'research_field' => $data['research_field'] ?? null,
                    'abstract_summary' => $data['abstract_summary'] ?? null,
                    'target_output_type' => $data['target_output_type'] ?? 'jurnal_nasional_sinta',
                    'target_submission_date' => $data['target_submission_date'] ?? null,
                    'target_acceptance_date' => $data['target_acceptance_date'] ?? null,
                ],
            );

            $participant->update(['last_progress_at' => now()]);

            $this->auditLogService->record(
                action: 'research_profile.saved',
                module: 'publications',
                auditable: $profile,
                newValues: ['research_topic' => $profile->research_topic],
                description: "Profil riset peserta #{$participant->id} disimpan oleh {$actor->name}.",
                actor: $actor,
            );

            return $profile;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPublication(
        Participant $participant,
        array $data,
        ?UploadedFile $evidenceFile,
        ?string $externalUrl,
        User $actor,
    ): Publication {
        return DB::transaction(function () use ($participant, $data, $evidenceFile, $externalUrl, $actor): Publication {
            $status = PublicationStatus::query()->findOrFail($data['publication_status_id']);

            $publication = Publication::query()->create([
                'participant_id' => $participant->id,
                'research_profile_id' => $participant->researchProfile?->id,
                'title' => $data['title'],
                'output_category' => $data['output_category'] ?? 'artikel_jurnal',
                'venue_name' => $data['venue_name'],
                'venue_type' => $data['venue_type'] ?? 'jurnal_nasional',
                'publisher' => $data['publisher'] ?? null,
                'venue_url' => $data['venue_url'] ?? null,
                'claimed_indexation' => $data['claimed_indexation'] ?? null,
                'authorship_role' => $data['authorship_role'],
                'co_authors' => $data['co_authors'] ?? null,
                'similarity_percentage' => $data['similarity_percentage'] ?? null,
                'target_date' => $data['target_date'] ?? null,
                'article_url' => $data['article_url'] ?? null,
                'publication_status_id' => $status->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $docVersion = null;
            if ($evidenceFile) {
                $docVersion = $this->documentStorageService->storeUploadedFile(
                    file: $evidenceFile,
                    documentable: $publication,
                    category: 'publication_evidence',
                    title: "Bukti Awal — {$status->name}",
                    uploader: $actor,
                    participant: $participant,
                );
            } elseif (! empty($externalUrl)) {
                $docVersion = $this->documentStorageService->storeExternalLink(
                    externalUrl: $externalUrl,
                    documentable: $publication,
                    category: 'publication_evidence',
                    title: "Tautan Awal — {$status->name}",
                    uploader: $actor,
                    participant: $participant,
                );
            }

            PublicationStatusHistory::query()->create([
                'publication_id' => $publication->id,
                'from_status_id' => null,
                'to_status_id' => $status->id,
                'changed_by' => $actor->id,
                'notes' => $data['notes'] ?? 'Pencatatan awal karya ilmiah pada GASPOL.',
                'document_version_id' => $docVersion?->id,
                'changed_at' => now(),
            ]);

            $participant->update(['last_progress_at' => now()]);

            $this->auditLogService->record(
                action: 'publication.created',
                module: 'publications',
                auditable: $publication,
                newValues: [
                    'title' => $publication->title,
                    'venue_name' => $publication->venue_name,
                    'status' => $status->code,
                ],
                description: "Karya ilmiah '{$publication->title}' dicatat oleh {$actor->name}.",
                actor: $actor,
            );

            return $publication;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePublication(Publication $publication, array $data, User $actor): Publication
    {
        return DB::transaction(function () use ($publication, $data, $actor): Publication {
            $oldTitle = $publication->title;

            $publication->update([
                'title' => $data['title'],
                'output_category' => $data['output_category'] ?? $publication->output_category,
                'venue_name' => $data['venue_name'],
                'venue_type' => $data['venue_type'] ?? $publication->venue_type,
                'publisher' => $data['publisher'] ?? null,
                'venue_url' => $data['venue_url'] ?? null,
                'claimed_indexation' => $data['claimed_indexation'] ?? null,
                'authorship_role' => $data['authorship_role'],
                'co_authors' => $data['co_authors'] ?? null,
                'similarity_percentage' => $data['similarity_percentage'] ?? null,
                'target_date' => $data['target_date'] ?? null,
                'article_url' => $data['article_url'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $publication->participant?->update(['last_progress_at' => now()]);

            $this->auditLogService->record(
                action: 'publication.updated',
                module: 'publications',
                auditable: $publication,
                oldValues: ['title' => $oldTitle],
                newValues: [
                    'title' => $publication->title,
                    'venue_name' => $publication->venue_name,
                    'similarity_percentage' => $publication->similarity_percentage,
                ],
                description: "Data karya ilmiah '{$publication->title}' diperbarui oleh {$actor->name}.",
                actor: $actor,
            );

            return $publication->fresh();
        });
    }

    public function changeStatus(
        Publication $publication,
        PublicationStatus $toStatus,
        ?string $notes,
        ?string $actualDate,
        ?UploadedFile $evidenceFile,
        ?string $externalUrl,
        User $actor,
    ): Publication {
        return DB::transaction(function () use ($publication, $toStatus, $notes, $actualDate, $evidenceFile, $externalUrl, $actor): Publication {
            $fromStatusId = $publication->publication_status_id;
            $fromCode = $publication->status?->code;

            $updatePayload = [
                'publication_status_id' => $toStatus->id,
            ];

            if ($toStatus->code === 'submitted') {
                $updatePayload['submitted_at'] = $actualDate ?: now()->toDateString();
            } elseif ($toStatus->code === 'accepted') {
                $updatePayload['accepted_at'] = $actualDate ?: now()->toDateString();
            } elseif ($toStatus->code === 'published') {
                $updatePayload['published_at'] = $actualDate ?: now()->toDateString();
            }

            $publication->update($updatePayload);

            $docVersion = null;
            if ($evidenceFile) {
                $docVersion = $this->documentStorageService->storeUploadedFile(
                    file: $evidenceFile,
                    documentable: $publication,
                    category: 'publication_evidence',
                    title: "Bukti Progres — {$toStatus->name}",
                    uploader: $actor,
                    participant: $publication->participant,
                    notes: $notes,
                );
            } elseif (! empty($externalUrl)) {
                $docVersion = $this->documentStorageService->storeExternalLink(
                    externalUrl: $externalUrl,
                    documentable: $publication,
                    category: 'publication_evidence',
                    title: "Tautan Bukti — {$toStatus->name}",
                    uploader: $actor,
                    participant: $publication->participant,
                    notes: $notes,
                );
            }

            PublicationStatusHistory::query()->create([
                'publication_id' => $publication->id,
                'from_status_id' => $fromStatusId,
                'to_status_id' => $toStatus->id,
                'changed_by' => $actor->id,
                'notes' => $notes,
                'document_version_id' => $docVersion?->id,
                'changed_at' => now(),
            ]);

            $publication->participant?->update(['last_progress_at' => now()]);

            $this->auditLogService->record(
                action: 'publication.status_changed',
                module: 'publications',
                auditable: $publication,
                oldValues: ['status' => $fromCode],
                newValues: [
                    'status' => $toStatus->code,
                    'notes' => $notes,
                    'has_evidence' => $docVersion !== null,
                ],
                description: "Status publikasi '{$publication->title}' diubah menjadi {$toStatus->name} oleh {$actor->name}.",
                actor: $actor,
            );

            return $publication->fresh(['status', 'statusHistories']);
        });
    }

    public function uploadDocument(
        Publication $publication,
        string $title,
        ?UploadedFile $file,
        ?string $externalUrl,
        ?string $notes,
        User $actor,
    ): ?DocumentVersion {
        $doc = null;

        if ($file) {
            $doc = $this->documentStorageService->storeUploadedFile(
                file: $file,
                documentable: $publication,
                category: 'publication_evidence',
                title: $title,
                uploader: $actor,
                participant: $publication->participant,
                notes: $notes,
            );
        } elseif (! empty($externalUrl)) {
            $doc = $this->documentStorageService->storeExternalLink(
                externalUrl: $externalUrl,
                documentable: $publication,
                category: 'publication_evidence',
                title: $title,
                uploader: $actor,
                participant: $publication->participant,
                notes: $notes,
            );
        }

        if ($doc) {
            $publication->participant?->update(['last_progress_at' => now()]);
        }

        return $doc;
    }
}
