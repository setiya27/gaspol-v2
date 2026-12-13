<?php

namespace App\Services;

use App\Enums\ParticipantStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\GaspolPeriod;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Models\Publication;
use App\Models\PublicationStatus;
use App\Models\ReadinessChecklist;
use App\Models\Registration;
use App\Models\Student;
use App\Models\SupervisionLog;
use App\Models\User;
use Spatie\Permission\Models\Role;

class DashboardAnalyticsService
{
    /**
     * @param  array{period_id?: ?string, angkatan?: ?string, kelas?: ?string, lecturer_id?: ?string, participant_status?: ?string}  $filters
     * @return array<string, mixed>
     */
    public function buildForUser(User $user, array $filters): array
    {
        $isProgramManager = $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::AdminProdi->value,
            UserRole::Kaprodi->value,
            UserRole::PimpinanFakultas->value,
        ]);
        $isLecturer = $user->hasRole(UserRole::DosenPembimbing->value);
        $isStudent = $user->hasRole(UserRole::Mahasiswa->value);
        $canViewAuditLogs = $user->can('audit_logs.view');

        if ($isStudent) {
            return $this->buildStudentDashboard($user);
        }

        $periodId = ! empty($filters['period_id']) ? (int) $filters['period_id'] : null;
        $angkatan = ! empty($filters['angkatan']) ? (int) $filters['angkatan'] : null;
        $kelas = ! empty($filters['kelas']) ? trim((string) $filters['kelas']) : null;
        $lecturerId = $isLecturer
            ? $user->lecturer?->id
            : (! empty($filters['lecturer_id']) ? (int) $filters['lecturer_id'] : null);
        $participantStatus = ! empty($filters['participant_status']) ? trim((string) $filters['participant_status']) : null;

        // Registrations base query
        $regQuery = Registration::query()
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
            ->when($angkatan, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('angkatan', $angkatan)))
            ->when($kelas, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('kelas', $kelas)));

        // Participants base query
        $partQuery = Participant::query()
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
            ->when($angkatan, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('angkatan', $angkatan)))
            ->when($kelas, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('kelas', $kelas)))
            ->when($lecturerId, fn ($q) => $q->whereHas('activeSupervisorAssignments', fn ($a) => $a->where('lecturer_id', $lecturerId)))
            ->when($participantStatus && in_array($participantStatus, ParticipantStatus::values(), true), fn ($q) => $q->where('status', $participantStatus));

        $participantIds = (clone $partQuery)->pluck('id');

        $programMetrics = [
            'registrants' => $isLecturer ? $participantIds->count() : (clone $regQuery)->count(),
            'accepted_participants' => $isLecturer ? $participantIds->count() : (clone $regQuery)->where('status', RegistrationStatus::Accepted)->count(),
            'active_participants' => (clone $partQuery)->whereIn('status', [ParticipantStatus::Active, ParticipantStatus::Mentoring, ParticipantStatus::ReadyForRecognition, ParticipantStatus::MbkmReported])->count(),
            'mentoring_participants' => (clone $partQuery)->where('status', ParticipantStatus::Mentoring)->count(),
            'ready_for_recognition' => (clone $partQuery)->where('status', ParticipantStatus::ReadyForRecognition)->count(),
            'mbkm_reported' => (clone $partQuery)->where('status', ParticipantStatus::MbkmReported)->count(),
            'completed_participants' => (clone $partQuery)->where('status', ParticipantStatus::Completed)->count(),
            'total_publications' => Publication::query()->whereIn('participant_id', $participantIds)->count(),
            'total_supervision_logs' => SupervisionLog::query()->whereIn('participant_id', $participantIds)->count(),
        ];

        // Publication distribution across master statuses
        $pubCountsByStatus = Publication::query()
            ->whereIn('participant_id', $participantIds)
            ->selectRaw('publication_status_id, COUNT(*) as total')
            ->groupBy('publication_status_id')
            ->pluck('total', 'publication_status_id');

        $publicationStatusChart = PublicationStatus::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'code', 'name', 'color_badge'])
            ->map(static fn (PublicationStatus $st): array => [
                'code' => $st->code,
                'name' => $st->name,
                'color' => $st->color_badge,
                'count' => (int) ($pubCountsByStatus->get($st->id) ?? 0),
            ])
            ->all();

        // Period trend (registrants, participants, ready, mbkm reported)
        $periodTrend = GaspolPeriod::query()
            ->withCount([
                'registrations',
                'participants',
                'participants as ready_count' => fn ($q) => $q->where('status', ParticipantStatus::ReadyForRecognition),
                'participants as mbkm_count' => fn ($q) => $q->where('status', ParticipantStatus::MbkmReported),
            ])
            ->orderBy('start_date')
            ->limit(8)
            ->get()
            ->map(static fn (GaspolPeriod $p): array => [
                'code' => $p->code,
                'name' => $p->name,
                'registrations' => $p->registrations_count,
                'participants' => $p->participants_count,
                'ready' => $p->ready_count,
                'mbkm' => $p->mbkm_count,
            ])
            ->all();

        // Supervisor achievement & workload recap
        $supervisorRecap = Lecturer::query()
            ->with('user:id,name')
            ->when($lecturerId, fn ($q) => $q->where('id', $lecturerId))
            ->where('is_active', true)
            ->withCount([
                'activeSupervisorAssignments as supervisees_count' => function ($q) use ($periodId): void {
                    if ($periodId) {
                        $q->whereHas('participant', fn ($p) => $p->where('period_id', $periodId));
                    }
                },
                'supervisionLogs as logs_count' => function ($q) use ($periodId): void {
                    if ($periodId) {
                        $q->whereHas('participant', fn ($p) => $p->where('period_id', $periodId));
                    }
                },
            ])
            ->orderByDesc('supervisees_count')
            ->limit(10)
            ->get()
            ->map(static fn (Lecturer $l): array => [
                'id' => $l->id,
                'name' => $l->user?->name ?? '—',
                'nidn' => $l->nidn,
                'supervisees' => $l->supervisees_count,
                'max_supervisees' => $l->max_supervisees,
                'logs' => $l->logs_count,
            ])
            ->all();

        // Role distribution (kept for Super Admin / Admin insight & backward compatibility)
        $roleDistribution = [];
        if ($isProgramManager) {
            $roles = Role::query()->withCount('users')->get()->keyBy('name');
            foreach (UserRole::cases() as $roleEnum) {
                $roleDistribution[] = [
                    'role' => $roleEnum->value,
                    'label' => $roleEnum->label(),
                    'color' => $roleEnum->badgeColor(),
                    'count' => (int) ($roles->get($roleEnum->value)?->users_count ?? 0),
                ];
            }
        }

        $recentAuditLogs = $canViewAuditLogs
            ? AuditLog::query()
                ->with('user:id,name,email')
                ->latest('created_at')
                ->limit(6)
                ->get()
                ->map(static fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'module' => $log->module,
                    'description' => $log->description,
                    'actor_name' => $log->user?->name ?? 'Sistem',
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])
                ->all()
            : [];

        return [
            'mode' => $isLecturer ? 'lecturer' : 'manager',
            'canViewAdminMetrics' => $isProgramManager,
            'canViewAuditLogs' => $canViewAuditLogs,
            'stats' => [
                'total_users' => User::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'inactive_users' => User::query()->where('is_active', false)->count(),
                'total_roles' => Role::query()->count(),
                'audit_logs_today' => AuditLog::query()->whereDate('created_at', today())->count(),
            ],
            'programMetrics' => $programMetrics,
            'publicationStatusChart' => $publicationStatusChart,
            'periodTrend' => $periodTrend,
            'supervisorRecap' => $supervisorRecap,
            'roleDistribution' => $roleDistribution,
            'recentAuditLogs' => $recentAuditLogs,
            'filterOptions' => [
                'periods' => GaspolPeriod::query()->orderByDesc('id')->get(['id', 'code', 'name']),
                'angkatans' => Student::query()->select('angkatan')->distinct()->orderByDesc('angkatan')->pluck('angkatan')->values()->all(),
                'kelasList' => Student::query()->whereNotNull('kelas')->where('kelas', '!=', '')->select('kelas')->distinct()->orderBy('kelas')->pluck('kelas')->values()->all(),
                'lecturers' => Lecturer::query()->with('user:id,name')->where('is_active', true)->get()->map(static fn (Lecturer $l): array => [
                    'id' => $l->id,
                    'name' => $l->user?->name ?? '—',
                ])->all(),
                'statuses' => ParticipantStatus::options(),
            ],
            'filters' => [
                'period_id' => $periodId ? (string) $periodId : '',
                'angkatan' => $angkatan ? (string) $angkatan : '',
                'kelas' => $kelas ?? '',
                'lecturer_id' => $lecturerId ? (string) $lecturerId : '',
                'participant_status' => $participantStatus ?? '',
            ],
            'announcements' => $this->latestAnnouncements(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStudentDashboard(User $user): array
    {
        $student = $user->student;
        $latestParticipant = $student
            ? Participant::query()
                ->with(['period:id,code,name', 'activeSupervisorAssignments.lecturer.user:id,name'])
                ->where('student_id', $student->id)
                ->latest('enrolled_at')
                ->first()
            : null;

        $latestReadiness = $latestParticipant
            ? ReadinessChecklist::query()
                ->where('participant_id', $latestParticipant->id)
                ->latest('updated_at')
                ->first()
            : null;

        return [
            'mode' => 'student',
            'canViewAdminMetrics' => false,
            'canViewAuditLogs' => false,
            'stats' => [
                'own_audit_events' => AuditLog::query()->where('user_id', $user->id)->count(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
            ],
            'studentSummary' => [
                'has_profile' => $student !== null,
                'nim' => $student?->nim,
                'registrations_count' => $student ? Registration::query()->where('student_id', $student->id)->count() : 0,
                'active_period' => $latestParticipant?->period?->name,
                'participant_status_label' => $latestParticipant?->status->label() ?? 'Belum menjadi peserta',
                'participant_status_color' => $latestParticipant?->status->badgeColor() ?? 'slate',
                'supervisors' => $latestParticipant
                    ? $latestParticipant->activeSupervisorAssignments->map(static fn ($a): string => $a->lecturer?->user?->name ?? '—')->values()->all()
                    : [],
                'logs_count' => $latestParticipant ? SupervisionLog::query()->where('participant_id', $latestParticipant->id)->count() : 0,
                'publications_count' => $latestParticipant ? Publication::query()->where('participant_id', $latestParticipant->id)->count() : 0,
                'readiness_label' => $latestReadiness?->status->label() ?? 'Belum dievaluasi',
                'readiness_color' => $latestReadiness?->status->badgeColor() ?? 'slate',
            ],
            'programMetrics' => [],
            'publicationStatusChart' => [],
            'periodTrend' => [],
            'supervisorRecap' => [],
            'roleDistribution' => [],
            'recentAuditLogs' => [],
            'filterOptions' => [],
            'filters' => [],
            'announcements' => $this->latestAnnouncements(),
        ];
    }

    /**
     * @return list<array{id: int, title: string, content: string, published_at: ?string, is_pinned: bool}>
     */
    private function latestAnnouncements(): array
    {
        return Announcement::query()
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->map(static fn (Announcement $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'content' => $a->content,
                'published_at' => $a->published_at?->toIso8601String(),
                'is_pinned' => $a->is_pinned,
            ])
            ->all();
    }
}
