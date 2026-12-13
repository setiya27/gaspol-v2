<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LecturerService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Lecturer
    {
        return DB::transaction(function () use ($data, $actor): Lecturer {
            if (! empty($data['user_id'])) {
                $user = User::query()->findOrFail($data['user_id']);
                if (! $user->hasRole(UserRole::DosenPembimbing->value)) {
                    $user->assignRole(UserRole::DosenPembimbing->value);
                }
            } else {
                $user = User::query()->create([
                    'name' => $data['name'],
                    'email' => strtolower(trim((string) $data['email'])),
                    'phone' => $data['phone'] ?? null,
                    'password' => $data['password'] ?? 'Gaspol123!',
                    'is_active' => (bool) ($data['is_active'] ?? true),
                    'email_verified_at' => now(),
                ]);
                $user->syncRoles([UserRole::DosenPembimbing->value]);
            }

            $lecturer = Lecturer::query()->create([
                'user_id' => $user->id,
                'nidn' => trim((string) $data['nidn']),
                'nip' => $data['nip'] ?? null,
                'academic_title' => $data['academic_title'] ?? null,
                'expertise' => $data['expertise'] ?? null,
                'max_supervisees' => (int) ($data['max_supervisees'] ?? 10),
                'phone' => $data['phone'] ?? $user->phone,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditLogService->record(
                action: 'lecturer.created',
                module: 'lecturers',
                auditable: $lecturer,
                newValues: [
                    'name' => $user->name,
                    'nidn' => $lecturer->nidn,
                    'max_supervisees' => $lecturer->max_supervisees,
                ],
                description: "Data dosen pembimbing {$user->name} (NIDN {$lecturer->nidn}) ditambahkan.",
                actor: $actor,
            );

            return $lecturer->load('user');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Lecturer $lecturer, array $data, User $actor): Lecturer
    {
        return DB::transaction(function () use ($lecturer, $data, $actor): Lecturer {
            $oldValues = [
                'nidn' => $lecturer->nidn,
                'max_supervisees' => $lecturer->max_supervisees,
                'is_active' => $lecturer->is_active,
            ];

            if (! empty($data['name'])) {
                $lecturer->user?->update([
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? $lecturer->user->phone,
                ]);
            }

            $lecturer->update([
                'nidn' => trim((string) $data['nidn']),
                'nip' => $data['nip'] ?? null,
                'academic_title' => $data['academic_title'] ?? null,
                'expertise' => $data['expertise'] ?? null,
                'max_supervisees' => (int) $data['max_supervisees'],
                'phone' => $data['phone'] ?? $lecturer->phone,
                'is_active' => (bool) $data['is_active'],
            ]);

            $this->auditLogService->record(
                action: 'lecturer.updated',
                module: 'lecturers',
                auditable: $lecturer,
                oldValues: $oldValues,
                newValues: [
                    'nidn' => $lecturer->nidn,
                    'max_supervisees' => $lecturer->max_supervisees,
                    'is_active' => $lecturer->is_active,
                ],
                description: "Data dosen pembimbing {$lecturer->user?->name} (NIDN {$lecturer->nidn}) diperbarui.",
                actor: $actor,
            );

            return $lecturer->fresh(['user']);
        });
    }
}
