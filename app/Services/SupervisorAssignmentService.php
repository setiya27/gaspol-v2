<?php

namespace App\Services;

use App\Enums\ParticipantStatus;
use App\Models\Lecturer;
use App\Models\Participant;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Notifications\GaspolActivityNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupervisorAssignmentService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function assign(Participant $participant, Lecturer $lecturer, string $roleType, User $actor): SupervisorAssignment
    {
        $this->ensureLecturerCanSupervise($lecturer);

        $alreadyRoleAssigned = $participant->activeSupervisorAssignments()
            ->where('role_type', $roleType)
            ->exists();

        if ($alreadyRoleAssigned) {
            throw ValidationException::withMessages([
                'role_type' => 'Peserta sudah memiliki pembimbing aktif untuk peran tersebut. Gunakan fitur Ganti Pembimbing untuk melakukan perubahan.',
            ]);
        }

        $alreadySameLecturer = $participant->activeSupervisorAssignments()
            ->where('lecturer_id', $lecturer->id)
            ->exists();

        if ($alreadySameLecturer) {
            throw ValidationException::withMessages([
                'lecturer_id' => 'Dosen tersebut sudah aktif menjadi pembimbing peserta ini.',
            ]);
        }

        return DB::transaction(function () use ($participant, $lecturer, $roleType, $actor): SupervisorAssignment {
            $assignment = SupervisorAssignment::query()->create([
                'participant_id' => $participant->id,
                'lecturer_id' => $lecturer->id,
                'role_type' => $roleType,
                'is_active' => true,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
            ]);

            if ($participant->status === ParticipantStatus::Active) {
                $participant->update([
                    'status' => ParticipantStatus::Mentoring,
                    'last_progress_at' => now(),
                ]);
            }

            $this->auditLogService->record(
                action: 'supervisor.assigned',
                module: 'supervisors',
                auditable: $assignment,
                newValues: [
                    'participant_id' => $participant->id,
                    'lecturer_id' => $lecturer->id,
                    'lecturer_name' => $lecturer->user?->name,
                    'role_type' => $roleType,
                ],
                description: "Dosen {$lecturer->user?->name} ditetapkan sebagai {$assignment->roleLabel()} untuk peserta #{$participant->id}.",
                actor: $actor,
            );

            $participant->student?->user?->notify(new GaspolActivityNotification(
                title: 'Penetapan Dosen Pembimbing',
                message: "{$lecturer->user?->name} ditetapkan sebagai {$assignment->roleLabel()} untuk pendampingan GASPOL Anda.",
                category: 'supervisor',
                actionUrl: route('participants.show', $participant->id),
            ));

            $lecturer->user?->notify(new GaspolActivityNotification(
                title: 'Penugasan Mahasiswa Bimbingan Baru',
                message: "Anda ditetapkan sebagai {$assignment->roleLabel()} untuk mahasiswa {$participant->student?->user?->name} ({$participant->student?->nim}).",
                category: 'supervisor',
                actionUrl: route('participants.show', $participant->id),
            ));

            return $assignment->load('lecturer.user');
        });
    }

    public function replace(
        Participant $participant,
        Lecturer $newLecturer,
        string $roleType,
        string $changeReason,
        User $actor,
    ): SupervisorAssignment {
        $current = $participant->activeSupervisorAssignments()
            ->with('lecturer.user')
            ->where('role_type', $roleType)
            ->first();

        if (! $current) {
            throw ValidationException::withMessages([
                'role_type' => 'Tidak ditemukan pembimbing aktif untuk peran tersebut.',
            ]);
        }

        if ($current->lecturer_id === $newLecturer->id) {
            throw ValidationException::withMessages([
                'new_lecturer_id' => 'Dosen pengganti harus berbeda dari pembimbing saat ini.',
            ]);
        }

        $this->ensureLecturerCanSupervise($newLecturer);

        return DB::transaction(function () use ($participant, $current, $newLecturer, $roleType, $changeReason, $actor): SupervisorAssignment {
            $oldLecturerName = $current->lecturer?->user?->name;
            $oldLecturerId = $current->lecturer_id;

            $current->update([
                'is_active' => false,
                'ended_at' => now(),
                'change_reason' => $changeReason,
            ]);

            $replacement = SupervisorAssignment::query()->create([
                'participant_id' => $participant->id,
                'lecturer_id' => $newLecturer->id,
                'role_type' => $roleType,
                'is_active' => true,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
                'change_reason' => $changeReason,
            ]);

            $this->auditLogService->record(
                action: 'supervisor.changed',
                module: 'supervisors',
                auditable: $replacement,
                oldValues: [
                    'lecturer_id' => $oldLecturerId,
                    'lecturer_name' => $oldLecturerName,
                ],
                newValues: [
                    'lecturer_id' => $newLecturer->id,
                    'lecturer_name' => $newLecturer->user?->name,
                    'role_type' => $roleType,
                    'change_reason' => $changeReason,
                ],
                description: "Pembimbing peserta #{$participant->id} diganti dari {$oldLecturerName} ke {$newLecturer->user?->name}. Alasan: {$changeReason}",
                actor: $actor,
            );

            return $replacement->load('lecturer.user');
        });
    }

    private function ensureLecturerCanSupervise(Lecturer $lecturer): void
    {
        if (! $lecturer->is_active) {
            throw ValidationException::withMessages([
                'lecturer_id' => 'Dosen pembimbing yang dipilih sedang dalam status nonaktif.',
            ]);
        }

        $activeCount = $lecturer->activeSupervisorAssignments()->count();
        if ($activeCount >= $lecturer->max_supervisees) {
            throw ValidationException::withMessages([
                'lecturer_id' => "Kuota bimbingan aktif dosen {$lecturer->user?->name} ({$lecturer->max_supervisees} mahasiswa) sudah penuh.",
            ]);
        }
    }
}
