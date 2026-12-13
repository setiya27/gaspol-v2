<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationStatus;
use App\Enums\UserRole;
use App\Http\Requests\Supervision\RespondConsultationRequest;
use App\Http\Requests\Supervision\StoreConsultationRequest;
use App\Models\Consultation;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Services\SupervisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConsultationController extends Controller
{
    public function __construct(
        private readonly SupervisionService $supervisionService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user->hasRole(UserRole::Mahasiswa->value);
        $isLecturer = $user->hasRole(UserRole::DosenPembimbing->value);

        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Consultation::query()
            ->with([
                'participant.student.user:id,name',
                'participant.period:id,code,name',
                'lecturer.user:id,name',
                'proposer:id,name',
            ]);

        if ($isStudent) {
            $studentId = $user->student?->id;
            $studentId ? $query->whereHas('participant', fn ($p) => $p->where('student_id', $studentId)) : $query->whereRaw('1 = 0');
        } elseif ($isLecturer) {
            $lecturerId = $user->lecturer?->id;
            $lecturerId ? $query->where('lecturer_id', $lecturerId) : $query->whereRaw('1 = 0');
        }

        $consultations = $query
            ->when($status !== '' && in_array($status, ConsultationStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('topic', 'like', "%{$search}%")
                        ->orWhereHas('participant.student.user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('lecturer.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('scheduled_at')
            ->paginate(10)
            ->withQueryString()
            ->through(static fn (Consultation $item): array => [
                'id' => $item->id,
                'participant_id' => $item->participant_id,
                'student_name' => $item->participant?->student?->user?->name,
                'student_nim' => $item->participant?->student?->nim,
                'period_name' => $item->participant?->period?->name,
                'lecturer_name' => $item->lecturer?->user?->name,
                'proposer_name' => $item->proposer?->name,
                'scheduled_at' => $item->scheduled_at?->toIso8601String(),
                'scheduled_at_input' => $item->scheduled_at?->format('Y-m-d\TH:i'),
                'mode' => $item->mode,
                'location_or_link' => $item->location_or_link,
                'topic' => $item->topic,
                'status' => $item->status->value,
                'status_label' => $item->status->label(),
                'status_color' => $item->status->badgeColor(),
                'reschedule_reason' => $item->reschedule_reason,
                'lecturer_notes' => $item->lecturer_notes,
            ]);

        // Options for proposing a consultation (Mahasiswa with active supervisor OR Lecturer with supervisees)
        $proposableTargets = [];
        if ($isStudent && $user->student) {
            $participants = Participant::query()
                ->with(['period:id,code,name', 'activeSupervisorAssignments.lecturer.user:id,name'])
                ->where('student_id', $user->student->id)
                ->get();

            foreach ($participants as $participant) {
                foreach ($participant->activeSupervisorAssignments as $assign) {
                    $proposableTargets[] = [
                        'participant_id' => $participant->id,
                        'lecturer_id' => $assign->lecturer_id,
                        'label' => "{$participant->period?->name} — {$assign->lecturer?->user?->name} ({$assign->roleLabel()})",
                    ];
                }
            }
        } elseif ($isLecturer && $user->lecturer) {
            $assignments = $user->lecturer
                ->activeSupervisorAssignments()
                ->with(['participant.student.user:id,name', 'participant.period:id,code,name'])
                ->get();

            foreach ($assignments as $assign) {
                $proposableTargets[] = [
                    'participant_id' => $assign->participant_id,
                    'lecturer_id' => $user->lecturer->id,
                    'label' => "{$assign->participant?->student?->user?->name} ({$assign->participant?->student?->nim}) — {$assign->participant?->period?->code}",
                ];
            }
        }

        return Inertia::render('Supervision/Consultations/Index', [
            'consultations' => $consultations,
            'proposableTargets' => $proposableTargets,
            'statusOptions' => ConsultationStatus::options(),
            'canPropose' => ($isStudent || $isLecturer) && count($proposableTargets) > 0,
            'canRespond' => $isLecturer || $user->hasRole(UserRole::SuperAdmin->value),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(StoreConsultationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $participant = Participant::query()->with('student')->findOrFail($validated['participant_id']);
        $lecturer = Lecturer::query()->findOrFail($validated['lecturer_id']);

        if ($user->hasRole(UserRole::Mahasiswa->value) && $participant->student?->user_id !== $user->id) {
            abort(403, 'Anda hanya dapat mengajukan jadwal konsultasi untuk kepesertaan Anda sendiri.');
        }

        if ($user->hasRole(UserRole::DosenPembimbing->value) && $lecturer->user_id !== $user->id) {
            abort(403, 'Anda hanya dapat membuat jadwal konsultasi atas nama bimbingan Anda sendiri.');
        }

        $this->supervisionService->proposeConsultation(
            participant: $participant,
            lecturer: $lecturer,
            data: $request->safe()->only(['scheduled_at', 'mode', 'location_or_link', 'topic']),
            actor: $user,
        );

        return back()->with('success', 'Jadwal konsultasi bimbingan berhasil diajukan.');
    }

    public function respond(RespondConsultationRequest $request, Consultation $consultation): RedirectResponse
    {
        $this->supervisionService->respondConsultation($consultation, $request->validated(), $request->user());

        return back()->with('success', 'Status jadwal konsultasi berhasil diperbarui.');
    }
}
