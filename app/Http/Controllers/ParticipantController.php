<?php

namespace App\Http\Controllers;

use App\Enums\ParticipantStatus;
use App\Enums\UserRole;
use App\Models\DocumentVersion;
use App\Models\GaspolPeriod;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Models\SupervisorAssignment;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ParticipantController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user->hasRole(UserRole::Mahasiswa->value);
        $isLecturer = $user->hasRole(UserRole::DosenPembimbing->value);

        $search = trim((string) $request->query('search', ''));
        $periodId = trim((string) $request->query('period_id', ''));
        $status = trim((string) $request->query('status', ''));
        $angkatan = trim((string) $request->query('angkatan', ''));

        $query = Participant::query()
            ->with([
                'period:id,code,name,academic_year',
                'student.user:id,name,email',
                'registration:id,registration_code,research_topic,target_venue',
                'activeSupervisorAssignments.lecturer.user:id,name',
            ])
            ->withCount('supervisionLogs');

        if ($isStudent) {
            $studentId = $user->student?->id;
            $studentId ? $query->where('student_id', $studentId) : $query->whereRaw('1 = 0');
        } elseif ($isLecturer) {
            $lecturerId = $user->lecturer?->id;
            $lecturerId
                ? $query->whereHas('supervisorAssignments', fn ($a) => $a->where('lecturer_id', $lecturerId))
                : $query->whereRaw('1 = 0');
        }

        $participants = $query
            ->when($periodId !== '', fn ($q) => $q->where('period_id', $periodId))
            ->when($status !== '' && in_array($status, ParticipantStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->when($angkatan !== '', fn ($q) => $q->whereHas('student', fn ($st) => $st->where('angkatan', (int) $angkatan)))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->whereHas('student', function ($st) use ($search): void {
                        $st->where('nim', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                    })->orWhereHas('registration', fn ($r) => $r->where('research_topic', 'like', "%{$search}%"));
                });
            })
            ->latest('enrolled_at')
            ->paginate(10)
            ->withQueryString()
            ->through(static fn (Participant $p): array => [
                'id' => $p->id,
                'period_id' => $p->period_id,
                'period_code' => $p->period?->code,
                'period_name' => $p->period?->name,
                'registration_code' => $p->registration?->registration_code,
                'research_topic' => $p->registration?->research_topic,
                'target_venue' => $p->registration?->target_venue,
                'student_name' => $p->student?->user?->name,
                'student_email' => $p->student?->user?->email,
                'student_nim' => $p->student?->nim,
                'student_angkatan' => $p->student?->angkatan,
                'student_semester' => $p->student?->semester,
                'student_kelas' => $p->student?->kelas,
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'status_color' => $p->status->badgeColor(),
                'supervisors' => $p->activeSupervisorAssignments
                    ->map(static fn (SupervisorAssignment $a): string => ($a->lecturer?->user?->name ?? '—')." ({$a->roleLabel()})")
                    ->values()
                    ->all(),
                'supervision_logs_count' => $p->supervision_logs_count,
                'enrolled_at' => $p->enrolled_at?->toIso8601String(),
                'last_progress_at' => $p->last_progress_at?->toIso8601String(),
            ]);

        return Inertia::render('Participants/Index', [
            'participants' => $participants,
            'periods' => GaspolPeriod::query()->orderByDesc('id')->get(['id', 'code', 'name']),
            'statusOptions' => ParticipantStatus::options(),
            'isLecturer' => $isLecturer,
            'canUpdateStatus' => $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value, UserRole::Kaprodi->value]),
            'filters' => [
                'search' => $search,
                'period_id' => $periodId,
                'status' => $status,
                'angkatan' => $angkatan,
            ],
        ]);
    }

    public function show(Request $request, Participant $participant): Response
    {
        Gate::authorize('view', $participant);

        $participant->load([
            'period:id,code,name,academic_year,semester_type,start_date,end_date',
            'student.user:id,name,email,phone',
            'registration.reviewer:id,name',
            'registration.approver:id,name',
            'registration.documents' => fn ($q) => $q->latest('version_number'),
            'supervisorAssignments.lecturer.user:id,name,email',
            'supervisorAssignments.assigner:id,name',
        ]);

        $history = Participant::query()
            ->with('period:id,code,name,academic_year')
            ->where('student_id', $participant->student_id)
            ->orderByDesc('enrolled_at')
            ->get()
            ->map(static fn (Participant $item): array => [
                'id' => $item->id,
                'period_code' => $item->period?->code,
                'period_name' => $item->period?->name,
                'status_label' => $item->status->label(),
                'status_color' => $item->status->badgeColor(),
                'enrolled_at' => $item->enrolled_at?->toIso8601String(),
            ])
            ->all();

        $user = $request->user();
        $canDownloadDocs = $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::AdminProdi->value,
            UserRole::Kaprodi->value,
            UserRole::Mahasiswa->value,
            UserRole::DosenPembimbing->value,
        ]);

        $canAssignSupervisor = $user->can('supervisors.assign');

        $availableLecturers = $canAssignSupervisor
            ? Lecturer::query()
                ->with('user:id,name')
                ->withCount('activeSupervisorAssignments')
                ->where('is_active', true)
                ->get()
                ->map(static fn (Lecturer $l): array => [
                    'id' => $l->id,
                    'name' => $l->user?->name ?? '—',
                    'nidn' => $l->nidn,
                    'active_count' => $l->active_supervisor_assignments_count,
                    'max_supervisees' => $l->max_supervisees,
                ])
                ->all()
            : [];

        return Inertia::render('Participants/Show', [
            'participant' => [
                'id' => $participant->id,
                'status' => $participant->status->value,
                'status_label' => $participant->status->label(),
                'status_color' => $participant->status->badgeColor(),
                'enrolled_at' => $participant->enrolled_at?->toIso8601String(),
                'completed_at' => $participant->completed_at?->toIso8601String(),
                'mbkm_reported_at' => $participant->mbkm_reported_at?->toIso8601String(),
                'mbkm_report_note' => $participant->mbkm_report_note,
                'last_progress_at' => $participant->last_progress_at?->toIso8601String(),
                'period' => [
                    'code' => $participant->period?->code,
                    'name' => $participant->period?->name,
                    'academic_year' => $participant->period?->academic_year,
                    'semester_type' => $participant->period?->semester_type,
                ],
                'student' => [
                    'name' => $participant->student?->user?->name,
                    'email' => $participant->student?->user?->email,
                    'nim' => $participant->student?->nim,
                    'program_studi' => $participant->student?->program_studi,
                    'angkatan' => $participant->student?->angkatan,
                    'semester' => $participant->student?->semester,
                    'kelas' => $participant->student?->kelas,
                    'gpa' => $participant->student?->gpa !== null ? (string) $participant->student->gpa : null,
                    'phone' => $participant->student?->phone ?? $participant->student?->user?->phone,
                ],
                'registration' => [
                    'code' => $participant->registration?->registration_code,
                    'research_topic' => $participant->registration?->research_topic,
                    'publication_plan' => $participant->registration?->publication_plan,
                    'target_venue' => $participant->registration?->target_venue,
                    'admin_notes' => $participant->registration?->admin_notes,
                    'reviewer_name' => $participant->registration?->reviewer?->name,
                    'approver_name' => $participant->registration?->approver?->name,
                    'approved_at' => $participant->registration?->approved_at?->toIso8601String(),
                ],
                'supervisors' => $participant->supervisorAssignments->map(static fn (SupervisorAssignment $a): array => [
                    'id' => $a->id,
                    'lecturer_id' => $a->lecturer_id,
                    'lecturer_name' => $a->lecturer?->user?->name,
                    'lecturer_nidn' => $a->lecturer?->nidn,
                    'role_type' => $a->role_type,
                    'role_label' => $a->roleLabel(),
                    'is_active' => $a->is_active,
                    'assigned_at' => $a->assigned_at?->toIso8601String(),
                    'ended_at' => $a->ended_at?->toIso8601String(),
                    'change_reason' => $a->change_reason,
                    'assigner_name' => $a->assigner?->name,
                ])->values()->all(),
                'documents' => $canDownloadDocs
                    ? $participant->registration->documents->map(static fn (DocumentVersion $doc): array => [
                        'id' => $doc->id,
                        'version_number' => $doc->version_number,
                        'title' => $doc->title,
                        'original_filename' => $doc->original_filename,
                        'download_url' => route('documents.download', $doc->id),
                        'created_at' => $doc->created_at?->toIso8601String(),
                    ])->values()->all()
                    : [],
            ],
            'participationHistory' => $history,
            'availableLecturers' => $availableLecturers,
            'statusOptions' => ParticipantStatus::options(),
            'canUpdateStatus' => $user->can('updateStatus', $participant),
            'canAssignSupervisor' => $canAssignSupervisor,
        ]);
    }

    public function updateStatus(Request $request, Participant $participant): RedirectResponse
    {
        Gate::authorize('updateStatus', $participant);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(ParticipantStatus::values())],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->registrationService->updateParticipantStatus(
            participant: $participant,
            newStatus: ParticipantStatus::from($validated['status']),
            note: $validated['note'] ?? null,
            actor: $request->user(),
        );

        return back()->with('success', 'Status peserta GASPOL berhasil diperbarui.');
    }
}
