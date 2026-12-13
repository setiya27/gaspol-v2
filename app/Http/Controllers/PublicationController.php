<?php

namespace App\Http\Controllers;

use App\Enums\AuthorshipRole;
use App\Enums\UserRole;
use App\Http\Requests\Publication\StorePublicationRequest;
use App\Http\Requests\Publication\UpdatePublicationStatusRequest;
use App\Models\DocumentVersion;
use App\Models\GaspolPeriod;
use App\Models\Participant;
use App\Models\Publication;
use App\Models\PublicationStatus;
use App\Models\PublicationStatusHistory;
use App\Services\PublicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PublicationController extends Controller
{
    public function __construct(
        private readonly PublicationService $publicationService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user->hasRole(UserRole::Mahasiswa->value);
        $isLecturer = $user->hasRole(UserRole::DosenPembimbing->value);
        $canDownloadDocs = ! $user->hasRole(UserRole::PimpinanFakultas->value);

        $search = trim((string) $request->query('search', ''));
        $periodId = trim((string) $request->query('period_id', ''));
        $statusId = trim((string) $request->query('status_id', ''));

        $query = Publication::query()
            ->with([
                'participant.student.user:id,name',
                'participant.period:id,code,name',
                'status:id,code,name,color_badge',
                'statusHistories' => fn ($q) => $q->with([
                    'fromStatus:id,name',
                    'toStatus:id,name,color_badge',
                    'actor:id,name',
                    'documentVersion:id,title,original_filename,stored_path,external_url',
                ])->limit(10),
                'documents' => fn ($q) => $q->latest('version_number'),
            ]);

        if ($isStudent) {
            $studentId = $user->student?->id;
            $studentId
                ? $query->whereHas('participant', fn ($p) => $p->where('student_id', $studentId))
                : $query->whereRaw('1 = 0');
        } elseif ($isLecturer) {
            $lecturerId = $user->lecturer?->id;
            $lecturerId
                ? $query->whereHas('participant.supervisorAssignments', fn ($a) => $a->where('lecturer_id', $lecturerId))
                : $query->whereRaw('1 = 0');
        }

        $publications = $query
            ->when($periodId !== '', fn ($q) => $q->whereHas('participant', fn ($p) => $p->where('period_id', $periodId)))
            ->when($statusId !== '', fn ($q) => $q->where('publication_status_id', $statusId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('venue_name', 'like', "%{$search}%")
                        ->orWhere('claimed_indexation', 'like', "%{$search}%")
                        ->orWhereHas('participant.student', function ($st) use ($search): void {
                            $st->where('nim', 'like', "%{$search}%")
                                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                        });
                });
            })
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString()
            ->through(static fn (Publication $pub): array => [
                'id' => $pub->id,
                'participant_id' => $pub->participant_id,
                'student_name' => $pub->participant?->student?->user?->name,
                'student_nim' => $pub->participant?->student?->nim,
                'period_name' => $pub->participant?->period?->name,
                'title' => $pub->title,
                'output_category' => $pub->output_category,
                'venue_name' => $pub->venue_name,
                'venue_type' => $pub->venue_type,
                'publisher' => $pub->publisher,
                'venue_url' => $pub->venue_url,
                'claimed_indexation' => $pub->claimed_indexation,
                'authorship_role' => $pub->authorship_role->value,
                'authorship_role_label' => $pub->authorship_role->label(),
                'co_authors' => $pub->co_authors,
                'similarity_percentage' => $pub->similarity_percentage !== null ? (string) $pub->similarity_percentage : null,
                'target_date' => $pub->target_date?->format('Y-m-d'),
                'submitted_at' => $pub->submitted_at?->format('Y-m-d'),
                'accepted_at' => $pub->accepted_at?->format('Y-m-d'),
                'published_at' => $pub->published_at?->format('Y-m-d'),
                'article_url' => $pub->article_url,
                'publication_status_id' => $pub->publication_status_id,
                'status_code' => $pub->status?->code,
                'status_name' => $pub->status?->name ?? '—',
                'status_color' => $pub->status?->color_badge ?? 'slate',
                'notes' => $pub->notes,
                'can_edit' => $user->can('update', $pub),
                'can_update_status' => $user->can('updateStatus', $pub),
                'histories' => $pub->statusHistories->map(static fn (PublicationStatusHistory $h): array => [
                    'id' => $h->id,
                    'from_status' => $h->fromStatus?->name,
                    'to_status' => $h->toStatus?->name,
                    'to_color' => $h->toStatus?->color_badge ?? 'slate',
                    'actor_name' => $h->actor?->name ?? 'Sistem',
                    'notes' => $h->notes,
                    'changed_at' => $h->changed_at?->toIso8601String(),
                    'evidence_download_url' => ($canDownloadDocs && $h->documentVersion?->stored_path)
                        ? route('documents.download', $h->documentVersion->id)
                        : null,
                    'evidence_external_url' => $h->documentVersion?->external_url,
                    'evidence_title' => $h->documentVersion?->title,
                ])->values()->all(),
                'documents' => $canDownloadDocs
                    ? $pub->documents->map(static fn (DocumentVersion $doc): array => [
                        'id' => $doc->id,
                        'version_number' => $doc->version_number,
                        'title' => $doc->title,
                        'original_filename' => $doc->original_filename,
                        'external_url' => $doc->external_url,
                        'download_url' => $doc->stored_path ? route('documents.download', $doc->id) : null,
                        'created_at' => $doc->created_at?->toIso8601String(),
                    ])->values()->all()
                    : [],
            ]);

        // Eligible participants for creating a publication
        $participantOptions = [];
        if ($isStudent && $user->student) {
            $participantOptions = Participant::query()
                ->with(['period:id,code,name', 'researchProfile'])
                ->where('student_id', $user->student->id)
                ->latest('id')
                ->get()
                ->map(static fn (Participant $p): array => [
                    'id' => $p->id,
                    'label' => "{$p->period?->name} ({$p->period?->code})",
                    'research_profile' => $p->researchProfile ? [
                        'research_topic' => $p->researchProfile->research_topic,
                        'research_field' => $p->researchProfile->research_field,
                        'abstract_summary' => $p->researchProfile->abstract_summary,
                        'target_output_type' => $p->researchProfile->target_output_type,
                        'target_submission_date' => $p->researchProfile->target_submission_date?->format('Y-m-d'),
                        'target_acceptance_date' => $p->researchProfile->target_acceptance_date?->format('Y-m-d'),
                    ] : null,
                ])
                ->all();
        } elseif ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value])) {
            $participantOptions = Participant::query()
                ->with(['student.user:id,name', 'period:id,code'])
                ->latest('id')
                ->limit(100)
                ->get()
                ->map(static fn (Participant $p): array => [
                    'id' => $p->id,
                    'label' => "{$p->student?->user?->name} ({$p->student?->nim}) — {$p->period?->code}",
                    'research_profile' => null,
                ])
                ->all();
        }

        // Detect participants with stale progress (> 14 days without update)
        $staleParticipantsCount = 0;
        if (! $isStudent) {
            $staleQuery = Participant::query()
                ->whereNotIn('status', ['completed', 'withdrawn'])
                ->where(function ($q): void {
                    $q->whereNull('last_progress_at')
                        ->orWhere('last_progress_at', '<', now()->subDays(14));
                });

            if ($isLecturer) {
                $lecturerId = $user->lecturer?->id;
                $lecturerId
                    ? $staleQuery->whereHas('activeSupervisorAssignments', fn ($a) => $a->where('lecturer_id', $lecturerId))
                    : $staleQuery->whereRaw('1 = 0');
            }

            $staleParticipantsCount = $staleQuery->count();
        }

        return Inertia::render('Publications/Index', [
            'publications' => $publications,
            'statuses' => PublicationStatus::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'code', 'name', 'color_badge']),
            'periods' => GaspolPeriod::query()->orderByDesc('id')->get(['id', 'code', 'name']),
            'authorshipRoles' => AuthorshipRole::options(),
            'participantOptions' => $participantOptions,
            'canCreate' => $user->can('publications.manage') && count($participantOptions) > 0,
            'canManageStatuses' => $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value]),
            'isStudent' => $isStudent,
            'staleParticipantsCount' => $staleParticipantsCount,
            'filters' => [
                'search' => $search,
                'period_id' => $periodId,
                'status_id' => $statusId,
            ],
        ]);
    }

    public function store(StorePublicationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $participant = Participant::query()->with(['student', 'researchProfile'])->findOrFail($validated['participant_id']);

        if ($user->hasRole(UserRole::Mahasiswa->value) && $participant->student?->user_id !== $user->id) {
            abort(403, 'Anda hanya dapat mencatat publikasi untuk kepesertaan Anda sendiri.');
        }

        $this->publicationService->createPublication(
            participant: $participant,
            data: $validated,
            evidenceFile: $request->file('evidence_file'),
            externalUrl: $validated['external_url'] ?? null,
            actor: $user,
        );

        return back()->with('success', 'Data karya ilmiah / publikasi berhasil dicatat.');
    }

    public function update(Request $request, Publication $publication): RedirectResponse
    {
        Gate::authorize('update', $publication);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'output_category' => ['required', 'string', 'max:60'],
            'venue_name' => ['required', 'string', 'max:191'],
            'venue_type' => ['required', 'string', Rule::in(['jurnal_nasional', 'jurnal_internasional', 'konferensi'])],
            'publisher' => ['nullable', 'string', 'max:150'],
            'venue_url' => ['nullable', 'url', 'max:500'],
            'claimed_indexation' => ['nullable', 'string', 'max:80'],
            'authorship_role' => ['required', 'string', Rule::in(AuthorshipRole::values())],
            'co_authors' => ['nullable', 'string', 'max:1000'],
            'similarity_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'target_date' => ['nullable', 'date'],
            'article_url' => ['nullable', 'url', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->publicationService->updatePublication($publication, $validated, $request->user());

        return back()->with('success', 'Informasi publikasi berhasil diperbarui.');
    }

    public function updateStatus(UpdatePublicationStatusRequest $request, Publication $publication): RedirectResponse
    {
        $validated = $request->validated();
        $toStatus = PublicationStatus::query()->findOrFail($validated['publication_status_id']);

        $this->publicationService->changeStatus(
            publication: $publication,
            toStatus: $toStatus,
            notes: $validated['notes'],
            actualDate: $validated['actual_date'] ?? null,
            evidenceFile: $request->file('evidence_file'),
            externalUrl: $validated['external_url'] ?? null,
            actor: $request->user(),
        );

        return back()->with('success', "Status publikasi diperbarui ke '{$toStatus->name}' dan tercatat pada riwayat.");
    }

    public function uploadDocument(Request $request, Publication $publication): RedirectResponse
    {
        Gate::authorize('uploadDocument', $publication);

        $allowedMimes = implode(',', config('gaspol.allowed_document_mimes', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('gaspol.max_upload_kb', 10240);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'file' => ['required_without:external_url', 'nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
            'external_url' => ['required_without:file', 'nullable', 'url', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'Judul versi dokumen wajib diisi.',
            'file.required_without' => 'Unggah berkas atau masukkan tautan dokumen eksternal.',
            'external_url.required_without' => 'Unggah berkas atau masukkan tautan dokumen eksternal.',
        ]);

        $this->publicationService->uploadDocument(
            publication: $publication,
            title: $validated['title'],
            file: $request->file('file'),
            externalUrl: $validated['external_url'] ?? null,
            notes: $validated['notes'] ?? null,
            actor: $request->user(),
        );

        return back()->with('success', 'Versi dokumen / bukti progres publikasi berhasil ditambahkan.');
    }
}
