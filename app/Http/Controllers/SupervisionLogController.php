<?php

namespace App\Http\Controllers;

use App\Enums\FollowUpStatus;
use App\Enums\UserRole;
use App\Http\Requests\Supervision\StoreSupervisionLogRequest;
use App\Http\Requests\Supervision\SubmitFollowUpRequest;
use App\Models\DocumentVersion;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Models\SupervisionLog;
use App\Services\SupervisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SupervisionLogController extends Controller
{
    public function __construct(
        private readonly SupervisionService $supervisionService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user->hasRole(UserRole::Mahasiswa->value);
        $isLecturer = $user->hasRole(UserRole::DosenPembimbing->value);

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('follow_up_status', ''));

        $query = SupervisionLog::query()
            ->with([
                'participant.student.user:id,name',
                'participant.period:id,code,name',
                'lecturer.user:id,name',
                'documents' => fn ($q) => $q->latest('version_number'),
            ]);

        if ($isStudent) {
            $studentId = $user->student?->id;
            $studentId ? $query->whereHas('participant', fn ($p) => $p->where('student_id', $studentId)) : $query->whereRaw('1 = 0');
        } elseif ($isLecturer) {
            $lecturerId = $user->lecturer?->id;
            $lecturerId ? $query->where('lecturer_id', $lecturerId) : $query->whereRaw('1 = 0');
        }

        $logs = $query
            ->when($status !== '' && in_array($status, FollowUpStatus::values(), true), fn ($q) => $q->where('follow_up_status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('topic', 'like', "%{$search}%")
                        ->orWhere('supervisor_notes', 'like', "%{$search}%")
                        ->orWhereHas('participant.student.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('consultation_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(static fn (SupervisionLog $log): array => [
                'id' => $log->id,
                'participant_id' => $log->participant_id,
                'student_name' => $log->participant?->student?->user?->name,
                'student_nim' => $log->participant?->student?->nim,
                'period_name' => $log->participant?->period?->name,
                'lecturer_name' => $log->lecturer?->user?->name,
                'consultation_date' => $log->consultation_date?->format('Y-m-d'),
                'media_or_location' => $log->media_or_location,
                'topic' => $log->topic,
                'supervisor_notes' => $log->supervisor_notes,
                'action_items' => $log->action_items,
                'target_completion_date' => $log->target_completion_date?->format('Y-m-d'),
                'follow_up_status' => $log->follow_up_status->value,
                'follow_up_status_label' => $log->follow_up_status->label(),
                'follow_up_status_color' => $log->follow_up_status->badgeColor(),
                'student_follow_up_note' => $log->student_follow_up_note,
                'documents' => $log->documents->map(static fn (DocumentVersion $doc): array => [
                    'id' => $doc->id,
                    'version_number' => $doc->version_number,
                    'title' => $doc->title,
                    'original_filename' => $doc->original_filename,
                    'external_url' => $doc->external_url,
                    'download_url' => $doc->stored_path ? route('documents.download', $doc->id) : null,
                    'created_at' => $doc->created_at?->toIso8601String(),
                ])->values()->all(),
            ]);

        // Supervised participants available for lecturer to record logs
        $supervisees = [];
        if ($isLecturer && $user->lecturer) {
            $supervisees = $user->lecturer
                ->activeSupervisorAssignments()
                ->with(['participant.student.user:id,name', 'participant.period:id,code'])
                ->get()
                ->map(static fn ($assign): array => [
                    'participant_id' => $assign->participant_id,
                    'label' => "{$assign->participant?->student?->user?->name} ({$assign->participant?->student?->nim}) — {$assign->participant?->period?->code}",
                ])
                ->all();
        } elseif ($user->hasRole(UserRole::SuperAdmin->value)) {
            $supervisees = Participant::query()
                ->with(['student.user:id,name', 'period:id,code'])
                ->has('activeSupervisorAssignments')
                ->get()
                ->map(static fn (Participant $p): array => [
                    'participant_id' => $p->id,
                    'label' => "{$p->student?->user?->name} ({$p->student?->nim}) — {$p->period?->code}",
                ])
                ->all();
        }

        return Inertia::render('Supervision/Logs/Index', [
            'logs' => $logs,
            'supervisees' => $supervisees,
            'followUpOptions' => FollowUpStatus::options(),
            'canCreateLog' => ($isLecturer || $user->hasRole(UserRole::SuperAdmin->value)) && count($supervisees) > 0,
            'isStudent' => $isStudent,
            'isLecturer' => $isLecturer || $user->hasRole(UserRole::SuperAdmin->value),
            'filters' => [
                'search' => $search,
                'follow_up_status' => $status,
            ],
        ]);
    }

    public function store(StoreSupervisionLogRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $participant = Participant::query()->findOrFail($validated['participant_id']);

        if ($user->hasRole(UserRole::DosenPembimbing->value)) {
            if (! $participant->isActivelySupervisedBy($user)) {
                abort(403, 'Anda hanya dapat mencatat bimbingan untuk mahasiswa bimbingan aktif Anda.');
            }
            $lecturer = $user->lecturer;
        } else {
            $assignment = $participant->activeSupervisorAssignments()->with('lecturer')->first();
            $lecturer = $assignment?->lecturer ?? Lecturer::query()->firstOrFail();
        }

        $this->supervisionService->createLog($participant, $lecturer, $validated, $user);

        return back()->with('success', 'Catatan hasil bimbingan berhasil disimpan ke logbook.');
    }

    public function update(StoreSupervisionLogRequest $request, SupervisionLog $supervisionLog): RedirectResponse
    {
        Gate::authorize('update', $supervisionLog);

        $this->supervisionService->updateLog($supervisionLog, $request->validated(), $request->user());

        return back()->with('success', 'Catatan logbook bimbingan berhasil diperbarui.');
    }

    public function submitFollowUp(SubmitFollowUpRequest $request, SupervisionLog $supervisionLog): RedirectResponse
    {
        $this->supervisionService->submitStudentFollowUp(
            log: $supervisionLog,
            data: $request->safe()->only(['student_follow_up_note', 'follow_up_status', 'document_title', 'external_url']),
            manuscriptFile: $request->file('manuscript'),
            actor: $request->user(),
        );

        return back()->with('success', 'Tindak lanjut dan versi dokumen naskah berhasil dikirim.');
    }
}
