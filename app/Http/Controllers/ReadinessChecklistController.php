<?php

namespace App\Http\Controllers;

use App\Enums\ReadinessStatus;
use App\Enums\UserRole;
use App\Models\GaspolPeriod;
use App\Models\Participant;
use App\Models\Publication;
use App\Models\ReadinessChecklist;
use App\Models\ReadinessItem;
use App\Models\ReadinessTemplate;
use App\Services\ReadinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReadinessChecklistController extends Controller
{
    public function __construct(
        private readonly ReadinessService $readinessService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user->hasRole(UserRole::Mahasiswa->value);
        $isLecturer = $user->hasRole(UserRole::DosenPembimbing->value);
        $canDownloadDocs = ! $user->hasRole(UserRole::PimpinanFakultas->value);

        $search = trim((string) $request->query('search', ''));
        $periodId = trim((string) $request->query('period_id', ''));
        $status = trim((string) $request->query('status', ''));

        $query = ReadinessChecklist::query()
            ->with([
                'participant.student.user:id,name',
                'participant.period:id,code,name',
                'publication:id,title,venue_name,claimed_indexation,similarity_percentage',
                'template:id,code,name,policy_reference,version',
                'evaluator:id,name',
                'items.documentVersion:id,title,original_filename,stored_path,external_url',
                'items.verifier:id,name',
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

        $checklists = $query
            ->when($periodId !== '', fn ($q) => $q->whereHas('participant', fn ($p) => $p->where('period_id', $periodId)))
            ->when($status !== '' && in_array($status, ReadinessStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('participant.student', function ($st) use ($search): void {
                    $st->where('nim', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString()
            ->through(static function (ReadinessChecklist $chk) use ($user, $canDownloadDocs): array {
                $totalRequired = $chk->items->where('is_required_snapshot', true)->count();
                $fulfilledRequired = $chk->items->where('is_required_snapshot', true)->where('is_fulfilled', true)->count();

                return [
                    'id' => $chk->id,
                    'participant_id' => $chk->participant_id,
                    'student_name' => $chk->participant?->student?->user?->name,
                    'student_nim' => $chk->participant?->student?->nim,
                    'period_name' => $chk->participant?->period?->name,
                    'publication_title' => $chk->publication?->title,
                    'publication_venue' => $chk->publication?->venue_name,
                    'publication_similarity' => $chk->publication?->similarity_percentage !== null ? (string) $chk->publication->similarity_percentage : null,
                    'template_name' => $chk->template?->name,
                    'template_version' => $chk->template?->version,
                    'policy_reference' => $chk->template?->policy_reference,
                    'status' => $chk->status->value,
                    'status_label' => $chk->status->label(),
                    'status_color' => $chk->status->badgeColor(),
                    'recommendation_notes' => $chk->recommendation_notes,
                    'evaluator_name' => $chk->evaluator?->name,
                    'evaluated_at' => $chk->evaluated_at?->toIso8601String(),
                    'mbkm_reported_at' => $chk->mbkm_reported_at?->toIso8601String(),
                    'mbkm_notes' => $chk->mbkm_notes,
                    'total_required' => $totalRequired,
                    'fulfilled_required' => $fulfilledRequired,
                    'can_upload_evidence' => $user->can('uploadEvidence', $chk),
                    'can_evaluate' => $user->can('evaluate', $chk),
                    'can_report_mbkm' => $user->can('reportMbkm', $chk)
                        && in_array($chk->status, [ReadinessStatus::ReadyToApply, ReadinessStatus::ReportedToMbkm], true),
                    'items' => $chk->items->map(static fn (ReadinessItem $item): array => [
                        'id' => $item->id,
                        'code' => $item->item_code_snapshot,
                        'label' => $item->item_label_snapshot,
                        'description' => $item->item_description_snapshot,
                        'is_required' => $item->is_required_snapshot,
                        'is_fulfilled' => $item->is_fulfilled,
                        'student_evidence_note' => $item->student_evidence_note,
                        'reviewer_note' => $item->reviewer_note,
                        'verifier_name' => $item->verifier?->name,
                        'document_filename' => $item->documentVersion?->original_filename,
                        'document_download_url' => ($canDownloadDocs && $item->documentVersion?->stored_path)
                            ? route('documents.download', $item->documentVersion->id)
                            : null,
                        'document_external_url' => $item->documentVersion?->external_url,
                    ])->values()->all(),
                ];
            });

        // Eligible participants to initialize a new checklist
        $participantOptions = [];
        if ($isStudent && $user->student) {
            $participantOptions = Participant::query()
                ->with(['period:id,code,name', 'publications:id,participant_id,title'])
                ->where('student_id', $user->student->id)
                ->get()
                ->map(static fn (Participant $p): array => [
                    'id' => $p->id,
                    'label' => "{$p->period?->name} ({$p->period?->code})",
                    'publications' => $p->publications->map(static fn ($pub): array => [
                        'id' => $pub->id,
                        'title' => $pub->title,
                    ])->values()->all(),
                ])
                ->all();
        } elseif ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value])) {
            $participantOptions = Participant::query()
                ->with(['student.user:id,name', 'period:id,code', 'publications:id,participant_id,title'])
                ->latest('id')
                ->limit(100)
                ->get()
                ->map(static fn (Participant $p): array => [
                    'id' => $p->id,
                    'label' => "{$p->student?->user?->name} ({$p->student?->nim}) — {$p->period?->code}",
                    'publications' => $p->publications->map(static fn ($pub): array => [
                        'id' => $pub->id,
                        'title' => $pub->title,
                    ])->values()->all(),
                ])
                ->all();
        } elseif ($isLecturer && $user->lecturer) {
            $participantOptions = $user->lecturer
                ->activeSupervisorAssignments()
                ->with(['participant.student.user:id,name', 'participant.period:id,code', 'participant.publications:id,participant_id,title'])
                ->get()
                ->map(static fn ($assign): array => [
                    'id' => $assign->participant_id,
                    'label' => "{$assign->participant?->student?->user?->name} ({$assign->participant?->student?->nim}) — {$assign->participant?->period?->code}",
                    'publications' => $assign->participant->publications->map(static fn ($pub): array => [
                        'id' => $pub->id,
                        'title' => $pub->title,
                    ])->values()->all(),
                ])
                ->all();
        }

        return Inertia::render('Readiness/Index', [
            'checklists' => $checklists,
            'templates' => ReadinessTemplate::query()->where('is_active', true)->orderByDesc('id')->get(['id', 'code', 'name', 'policy_reference', 'version']),
            'participantOptions' => $participantOptions,
            'periods' => GaspolPeriod::query()->orderByDesc('id')->get(['id', 'code', 'name']),
            'statusOptions' => ReadinessStatus::options(),
            'canInitialize' => count($participantOptions) > 0,
            'canManageTemplates' => $user->can('readiness.templates.manage'),
            'filters' => [
                'search' => $search,
                'period_id' => $periodId,
                'status' => $status,
            ],
        ]);
    }

    public function initialize(Request $request, Participant $participant): RedirectResponse
    {
        Gate::authorize('view', $participant);

        $user = $request->user();
        if ($user->hasRole(UserRole::PimpinanFakultas->value)) {
            abort(403);
        }

        $validated = $request->validate([
            'template_id' => ['required', 'integer', 'exists:readiness_templates,id'],
            'publication_id' => ['nullable', 'integer', 'exists:publications,id'],
        ]);

        $template = ReadinessTemplate::query()->findOrFail($validated['template_id']);
        $publication = ! empty($validated['publication_id'])
            ? Publication::query()->findOrFail($validated['publication_id'])
            : null;

        $this->readinessService->initializeChecklist($participant, $template, $publication, $user);

        return back()->with('success', 'Checklist pemeriksaan kesiapan rekognisi internal berhasil dibuat.');
    }

    public function uploadItemEvidence(Request $request, ReadinessItem $readinessItem): RedirectResponse
    {
        Gate::authorize('uploadEvidence', $readinessItem->checklist);

        $allowedMimes = implode(',', config('gaspol.allowed_document_mimes', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('gaspol.max_upload_kb', 10240);

        $validated = $request->validate([
            'student_evidence_note' => ['required', 'string', 'max:2000'],
            'evidence_file' => ['nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
            'external_url' => ['nullable', 'url', 'max:500'],
        ], [
            'student_evidence_note.required' => 'Catatan bukti kelengkapan wajib diisi.',
        ]);

        $this->readinessService->submitItemEvidence(
            item: $readinessItem,
            note: $validated['student_evidence_note'],
            file: $request->file('evidence_file'),
            externalUrl: $validated['external_url'] ?? null,
            actor: $request->user(),
        );

        return back()->with('success', "Bukti untuk butir {$readinessItem->item_code_snapshot} berhasil disimpan.");
    }

    public function evaluate(Request $request, ReadinessChecklist $readinessChecklist): RedirectResponse
    {
        Gate::authorize('evaluate', $readinessChecklist);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                ReadinessStatus::NotReady->value,
                ReadinessStatus::NeedsImprovement->value,
                ReadinessStatus::ReadyToApply->value,
                ReadinessStatus::Completed->value,
            ])],
            'recommendation_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:readiness_items,id'],
            'items.*.is_fulfilled' => ['required', 'boolean'],
            'items.*.reviewer_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->readinessService->evaluateChecklist(
            checklist: $readinessChecklist,
            itemsInput: $validated['items'],
            status: ReadinessStatus::from($validated['status']),
            recommendationNotes: $validated['recommendation_notes'] ?? null,
            actor: $request->user(),
        );

        return back()->with('success', 'Hasil evaluasi kesiapan rekognisi internal berhasil disimpan.');
    }

    public function reportMbkm(Request $request, ReadinessChecklist $readinessChecklist): RedirectResponse
    {
        Gate::authorize('reportMbkm', $readinessChecklist);

        $validated = $request->validate([
            'mbkm_reported_at' => ['nullable', 'date'],
            'mbkm_notes' => ['required', 'string', 'max:2000'],
        ], [
            'mbkm_notes.required' => 'Keterangan pelaporan pengajuan di MBKM UNIMMA wajib diisi.',
        ]);

        $this->readinessService->reportMbkmSubmission(
            checklist: $readinessChecklist,
            reportedAt: $validated['mbkm_reported_at'] ?? null,
            notes: $validated['mbkm_notes'],
            actor: $request->user(),
        );

        return back()->with('success', 'Informasi monitoring pelaporan pengajuan di MBKM UNIMMA berhasil dicatat.');
    }
}
