<?php

namespace App\Http\Controllers;

use App\Http\Requests\Student\UpdateStudentProfileRequest;
use App\Models\Student;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentProfileController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();
        $student = $user->student;

        return Inertia::render('Students/Profile', [
            'student' => $student ? [
                'id' => $student->id,
                'nim' => $student->nim,
                'program_studi' => $student->program_studi,
                'angkatan' => $student->angkatan,
                'semester' => $student->semester,
                'kelas' => $student->kelas,
                'institution_email' => $student->institution_email,
                'phone' => $student->phone,
                'gpa' => $student->gpa !== null ? (string) $student->gpa : '',
            ] : null,
            'defaultEmail' => $user->email,
            'defaultPhone' => $user->phone ?? '',
        ]);
    }

    public function update(UpdateStudentProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $student = Student::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'nim' => trim((string) $validated['nim']),
                'program_studi' => $validated['program_studi'],
                'angkatan' => (int) $validated['angkatan'],
                'semester' => (int) $validated['semester'],
                'kelas' => $validated['kelas'] ?? null,
                'institution_email' => $validated['institution_email'] ?? $user->email,
                'phone' => $validated['phone'] ?? $user->phone,
                'gpa' => $validated['gpa'] !== null && $validated['gpa'] !== '' ? $validated['gpa'] : null,
            ],
        );

        $this->auditLogService->record(
            action: 'student.profile_saved',
            module: 'students',
            auditable: $student,
            newValues: [
                'nim' => $student->nim,
                'angkatan' => $student->angkatan,
                'semester' => $student->semester,
                'kelas' => $student->kelas,
            ],
            description: "Profil akademik mahasiswa {$user->name} (NIM {$student->nim}) diperbarui.",
            actor: $user,
        );

        return back()->with('success', 'Profil akademik mahasiswa berhasil disimpan.');
    }
}
