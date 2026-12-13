<?php

namespace App\Http\Controllers;

use App\Models\Lecturer;
use App\Models\Participant;
use App\Services\SupervisorAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupervisorAssignmentController extends Controller
{
    public function __construct(
        private readonly SupervisorAssignmentService $assignmentService,
    ) {}

    public function assign(Request $request, Participant $participant): RedirectResponse
    {
        $validated = $request->validate([
            'lecturer_id' => ['required', 'integer', 'exists:lecturers,id'],
            'role_type' => ['required', 'string', Rule::in(['primary', 'co_supervisor'])],
        ], [
            'lecturer_id.required' => 'Dosen pembimbing wajib dipilih.',
        ]);

        $lecturer = Lecturer::query()->with('user')->findOrFail($validated['lecturer_id']);

        $this->assignmentService->assign(
            participant: $participant,
            lecturer: $lecturer,
            roleType: $validated['role_type'],
            actor: $request->user(),
        );

        return back()->with('success', "Dosen pembimbing {$lecturer->user?->name} berhasil ditetapkan.");
    }

    public function replace(Request $request, Participant $participant): RedirectResponse
    {
        $validated = $request->validate([
            'new_lecturer_id' => ['required', 'integer', 'exists:lecturers,id'],
            'role_type' => ['required', 'string', Rule::in(['primary', 'co_supervisor'])],
            'change_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'new_lecturer_id.required' => 'Dosen pembimbing pengganti wajib dipilih.',
            'change_reason.required' => 'Alasan perubahan pembimbing wajib diisi.',
            'change_reason.min' => 'Alasan perubahan pembimbing minimal 10 karakter.',
        ]);

        $newLecturer = Lecturer::query()->with('user')->findOrFail($validated['new_lecturer_id']);

        $this->assignmentService->replace(
            participant: $participant,
            newLecturer: $newLecturer,
            roleType: $validated['role_type'],
            changeReason: $validated['change_reason'],
            actor: $request->user(),
        );

        return back()->with('success', "Pembimbing berhasil diganti ke {$newLecturer->user?->name} dan riwayat perubahan telah dicatat.");
    }
}
