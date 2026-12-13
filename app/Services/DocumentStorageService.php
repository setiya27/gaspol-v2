<?php

namespace App\Services;

use App\Models\DocumentVersion;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentStorageService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function storeUploadedFile(
        UploadedFile $file,
        Model $documentable,
        string $category,
        string $title,
        User $uploader,
        ?Participant $participant = null,
        ?int $periodId = null,
        ?string $notes = null,
    ): DocumentVersion {
        $disk = (string) config('gaspol.storage_disk', 'gaspol_private');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $folderPeriod = $periodId ?? $participant?->period_id ?? 'general';
        $folderOwner = $participant?->id ?? ('user-'.$uploader->id);
        $directory = "period-{$folderPeriod}/{$folderOwner}/{$category}";
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($directory, $storedName, $disk);

        return DB::transaction(function () use (
            $file,
            $documentable,
            $category,
            $title,
            $uploader,
            $participant,
            $notes,
            $storedPath
        ): DocumentVersion {
            $nextVersion = $this->prepareNextVersion($documentable, $category);

            $document = DocumentVersion::query()->create([
                'participant_id' => $participant?->id,
                'documentable_type' => $documentable::class,
                'documentable_id' => $documentable->getKey(),
                'version_number' => $nextVersion,
                'category' => $category,
                'title' => $title,
                'original_filename' => $this->sanitizeFilename($file->getClientOriginalName()),
                'stored_path' => $storedPath,
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'notes' => $notes,
                'uploaded_by' => $uploader->id,
                'is_latest' => true,
            ]);

            $this->auditLogService->record(
                action: 'document.uploaded',
                module: 'documents',
                auditable: $document,
                newValues: [
                    'category' => $category,
                    'title' => $title,
                    'version_number' => $nextVersion,
                    'original_filename' => $document->original_filename,
                    'mime_type' => $document->mime_type,
                    'file_size' => $document->file_size,
                ],
                description: "Dokumen privat '{$title}' (v{$nextVersion}) diunggah oleh {$uploader->name}.",
                actor: $uploader,
            );

            return $document;
        });
    }

    public function storeExternalLink(
        string $externalUrl,
        Model $documentable,
        string $category,
        string $title,
        User $uploader,
        ?Participant $participant = null,
        ?string $notes = null,
    ): DocumentVersion {
        return DB::transaction(function () use (
            $externalUrl,
            $documentable,
            $category,
            $title,
            $uploader,
            $participant,
            $notes
        ): DocumentVersion {
            $nextVersion = $this->prepareNextVersion($documentable, $category);

            $document = DocumentVersion::query()->create([
                'participant_id' => $participant?->id,
                'documentable_type' => $documentable::class,
                'documentable_id' => $documentable->getKey(),
                'version_number' => $nextVersion,
                'category' => $category,
                'title' => $title,
                'external_url' => $externalUrl,
                'notes' => $notes,
                'uploaded_by' => $uploader->id,
                'is_latest' => true,
            ]);

            $this->auditLogService->record(
                action: 'document.link_added',
                module: 'documents',
                auditable: $document,
                newValues: [
                    'category' => $category,
                    'title' => $title,
                    'version_number' => $nextVersion,
                    'external_url' => $externalUrl,
                ],
                description: "Tautan dokumen '{$title}' (v{$nextVersion}) ditambahkan oleh {$uploader->name}.",
                actor: $uploader,
            );

            return $document;
        });
    }

    public function download(DocumentVersion $document, User $actor): StreamedResponse
    {
        $disk = (string) config('gaspol.storage_disk', 'gaspol_private');

        abort_if(empty($document->stored_path) || ! Storage::disk($disk)->exists($document->stored_path), 404, 'Berkas tidak ditemukan di penyimpanan privat.');

        $this->auditLogService->record(
            action: 'document.downloaded',
            module: 'documents',
            auditable: $document,
            newValues: [
                'document_id' => $document->id,
                'original_filename' => $document->original_filename,
            ],
            description: "Dokumen privat '{$document->title}' (v{$document->version_number}) diunduh oleh {$actor->name}.",
            actor: $actor,
        );

        $downloadName = $document->original_filename ?: ('dokumen-gaspol-'.$document->id);

        return Storage::disk($disk)->download(
            $document->stored_path,
            $downloadName,
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ],
        );
    }

    private function prepareNextVersion(Model $documentable, string $category): int
    {
        $query = DocumentVersion::query()
            ->where('documentable_type', $documentable::class)
            ->where('documentable_id', $documentable->getKey())
            ->where('category', $category);

        $currentMax = (int) ($query->max('version_number') ?? 0);

        $query->where('is_latest', true)->update(['is_latest' => false]);

        return $currentMax + 1;
    }

    private function sanitizeFilename(string $filename): string
    {
        $clean = preg_replace('/[^\pL\pN\.\-_ ]/u', '', basename($filename));

        return Str::limit(trim((string) $clean) ?: 'dokumen', 180, '');
    }
}
