<?php

namespace App\Http\Controllers;

use App\Enums\PeriodStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Http\Requests\Registration\DecideRegistrationRequest;
use App\Http\Requests\Registration\ReviewRegistrationRequest;
use App\Http\Requests\Registration\StoreRegistrationRequest;
use App\Http\Requests\Registration\UpdateRegistrationRequest;
use App\Models\DocumentVersion;
use App\Models\GaspolPeriod;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user->hasRole(UserRole::Mahasiswa->value);
        $studentProfile = $isStudent ? $user->student : null;

        $search = trim((string) $request->query('search', ''));
        $periodId = trim((string) $request->query('period_id', ''));
        $status = trim((string) $request->query('status', ''));

        $registrationsQuery = Registration::query()
            ->with([
                'period:id,code,name,status',
                'student.user:id,name,email',
                'reviewer:id,name',
                'approver:id,name',
                'participant:id,registration_id,status',
                'documents' => fn ($q) => $q->latest('version_number'),
            ]);

        if ($isStudent) {
            if ($studentProfile) {
                $registrationsQuery->where('student_id', $studentProfile->id);
            } else {
                $registrationsQuery->whereRaw('1 = 0');
            }
        }

        $registrations = $registrationsQuery
            ->when($periodId !== '', fn ($q) => $q->where('period_id', $periodId))
            ->when($status !== '' && in_array($status, RegistrationStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('registration_code', 'like', "%{$search}%")
                        ->orWhere('research_topic', 'like', "%{$search}%")
                        ->orWhereHas('student', function ($st) use ($search): void {
                            $st->where('nim', 'like', "%{$search}%")
                                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                        });
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(static fn (Registration $reg): array => [
                'id' => $reg->id,
                'registration_code' => $reg->registration_code,
                'period_id' => $reg->period_id,
                'period_code' => $reg->period?->code,
                'period_name' => $reg->period?->name,
                'student_name' => $reg->student?->user?->name,
                'student_nim' => $reg->student?->nim,
                'student_angkatan' => $reg->student?->angkatan,
                'student_semester' => $reg->student?->semester,
                'student_gpa' => $reg->student?->gpa !== null ? (string) $reg->student->gpa : null,
                'research_topic' => $reg->research_topic,
                'publication_plan' => $reg->publication_plan,
                'target_venue' => $reg->target_venue,
                'status' => $reg->status->value,
                'status_label' => $reg->status->label(),
                'status_color' => $reg->status->badgeColor(),
                'admin_notes' => $reg->admin_notes,
                'reviewer_name' => $reg->reviewer?->name,
                'reviewed_at' => $reg->reviewed_at?->toIso8601String(),
                'approver_name' => $reg->approver?->name,
                'approved_at' => $reg->approved_at?->toIso8601String(),
                'participant_id' => $reg->participant?->id,
                'created_at' => $reg->created_at?->toIso8601String(),
                'can_revise' => in_array($reg->status, [RegistrationStatus::Submitted, RegistrationStatus::RevisionNeeded], true),
                'documents' => $reg->documents->map(static fn (DocumentVersion $doc): array => [
                    'id' => $doc->id,
                    'version_number' => $doc->version_number,
                    'title' => $doc->title,
                    'original_filename' => $doc->original_filename,
                    'download_url' => route('documents.download', $doc->id),
                    'created_at' => $doc->created_at?->toIso8601String(),
                ])->values()->all(),
            ]);

        $openPeriods = GaspolPeriod::query()
            ->where('status', PeriodStatus::Open)
            ->where('is_archived', false)
            ->where('registration_open_at', '<=', now())
            ->where('registration_close_at', '>=', now())
            ->orderByDesc('id')
            ->get()
            ->map(static fn (GaspolPeriod $period): array => [
                'id' => $period->id,
                'code' => $period->code,
                'name' => $period->name,
                'academic_year' => $period->academic_year,
                'min_semester' => $period->min_semester,
                'min_gpa' => $period->min_gpa !== null ? (string) $period->min_gpa : null,
                'quota' => $period->quota,
                'registration_close_at' => $period->registration_close_at?->toIso8601String(),
            ])
            ->all();

        $allPeriods = GaspolPeriod::query()
            ->orderByDesc('id')
            ->get(['id', 'code', 'name']);

        return Inertia::render('Registrations/Index', [
            'registrations' => $registrations,
            'openPeriods' => $openPeriods,
            'periods' => $allPeriods,
            'statusOptions' => RegistrationStatus::options(),
            'isStudent' => $isStudent,
            'hasStudentProfile' => $studentProfile !== null,
            'filters' => [
                'search' => $search,
                'period_id' => $periodId,
                'status' => $status,
            ],
            'summary' => $isStudent
                ? [
                    'total' => $studentProfile ? Registration::query()->where('student_id', $studentProfile->id)->count() : 0,
                    'accepted' => $studentProfile ? Registration::query()->where('student_id', $studentProfile->id)->where('status', RegistrationStatus::Accepted)->count() : 0,
                    'pending' => $studentProfile ? Registration::query()->where('student_id', $studentProfile->id)->whereIn('status', [RegistrationStatus::Submitted, RegistrationStatus::UnderReview, RegistrationStatus::RevisionNeeded])->count() : 0,
                ]
                : [
                    'total' => Registration::query()->count(),
                    'accepted' => Registration::query()->where('status', RegistrationStatus::Accepted)->count(),
                    'pending' => Registration::query()->whereIn('status', [RegistrationStatus::Submitted, RegistrationStatus::UnderReview, RegistrationStatus::RevisionNeeded])->count(),
                ],
        ]);
    }

    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $student = $request->user()->student;

        if (! $student) {
            return redirect()
                ->route('student.profile.edit')
                ->with('warning', 'Lengkapi profil akademik (NIM, angkatan, semester) terlebih dahulu sebelum mendaftar GASPOL.');
        }

        $this->registrationService->submit(
            student: $student,
            data: $request->safe()->only(['period_id', 'research_topic', 'publication_plan', 'target_venue']),
            document: $request->file('document'),
            actor: $request->user(),
        );

        return back()->with('success', 'Pendaftaran internal GASPOL berhasil dikirim.');
    }

    public function update(UpdateRegistrationRequest $request, Registration $registration): RedirectResponse
    {
        $this->registrationService->revise(
            registration: $registration,
            data: $request->safe()->only(['research_topic', 'publication_plan', 'target_venue']),
            document: $request->file('document'),
            actor: $request->user(),
        );

        return back()->with('success', 'Data pendaftaran GASPOL berhasil diperbarui.');
    }

    public function review(ReviewRegistrationRequest $request, Registration $registration): RedirectResponse
    {
        $this->registrationService->review($registration, $request->validated(), $request->user());

        return back()->with('success', 'Hasil pemeriksaan kelengkapan pendaftaran berhasil disimpan.');
    }

    public function decide(DecideRegistrationRequest $request, Registration $registration): RedirectResponse
    {
        $validated = $request->validated();

        $this->registrationService->decide(
            registration: $registration,
            decision: $validated['decision'],
            notes: $validated['notes'] ?? null,
            actor: $request->user(),
        );

        $message = $validated['decision'] === RegistrationStatus::Accepted->value
            ? 'Peserta GASPOL berhasil ditetapkan dan didaftarkan sebagai peserta aktif.'
            : 'Status pendaftaran ditetapkan sebagai Tidak Diterima.';

        return back()->with('success', $message);
    }
}
