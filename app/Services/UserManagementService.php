<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array{name: string, email: string, phone?: ?string, password: string, role: string, is_active?: bool}  $data
     */
    public function createUser(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => $data['is_active'] ?? true,
                'email_verified_at' => now(),
            ]);

            $user->syncRoles([$data['role']]);

            $this->auditLogService->record(
                action: 'user.created',
                module: 'users',
                auditable: $user,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $data['role'],
                    'is_active' => $user->is_active,
                ],
                description: "Akun pengguna {$user->name} ({$user->email}) dibuat dengan peran {$data['role']}.",
                actor: $actor,
            );

            return $user;
        });
    }

    /**
     * @param  array{name: string, email: string, phone?: ?string, password?: ?string, role: string, is_active: bool}  $data
     */
    public function updateUser(User $target, array $data, User $actor): User
    {
        if ($target->id === $actor->id) {
            if (! $data['is_active']) {
                throw ValidationException::withMessages([
                    'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ]);
            }

            if ($target->hasRole(UserRole::SuperAdmin->value) && $data['role'] !== UserRole::SuperAdmin->value) {
                throw ValidationException::withMessages([
                    'role' => 'Anda tidak dapat menghapus peran Super Admin dari akun Anda sendiri.',
                ]);
            }
        }

        return DB::transaction(function () use ($target, $data, $actor): User {
            $oldValues = [
                'name' => $target->name,
                'email' => $target->email,
                'phone' => $target->phone,
                'role' => $target->getRoleNames()->first(),
                'is_active' => $target->is_active,
            ];

            $payload = [
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'],
            ];

            if (! empty($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $target->update($payload);
            $target->syncRoles([$data['role']]);

            $this->auditLogService->record(
                action: 'user.updated',
                module: 'users',
                auditable: $target,
                oldValues: $oldValues,
                newValues: [
                    'name' => $target->name,
                    'email' => $target->email,
                    'phone' => $target->phone,
                    'role' => $data['role'],
                    'is_active' => $target->is_active,
                    'password_changed' => ! empty($data['password']),
                ],
                description: "Akun pengguna {$target->name} ({$target->email}) diperbarui.",
                actor: $actor,
            );

            return $target->fresh(['roles']);
        });
    }

    public function toggleActive(User $target, User $actor): User
    {
        if ($target->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        return DB::transaction(function () use ($target, $actor): User {
            $previousStatus = $target->is_active;
            $target->update(['is_active' => ! $previousStatus]);

            $statusText = $target->is_active ? 'diaktifkan' : 'dinonaktifkan';

            $this->auditLogService->record(
                action: $target->is_active ? 'user.activated' : 'user.deactivated',
                module: 'users',
                auditable: $target,
                oldValues: ['is_active' => $previousStatus],
                newValues: ['is_active' => $target->is_active],
                description: "Akun pengguna {$target->name} ({$target->email}) {$statusText}.",
                actor: $actor,
            );

            return $target;
        });
    }

    public function deleteUser(User $target, User $actor): void
    {
        if ($target->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        DB::transaction(function () use ($target, $actor): void {
            $snapshot = [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->getRoleNames()->first(),
            ];

            $this->auditLogService->record(
                action: 'user.deleted',
                module: 'users',
                auditable: $target,
                oldValues: $snapshot,
                description: "Akun pengguna {$target->name} ({$target->email}) dihapus.",
                actor: $actor,
            );

            $target->delete();
        });
    }
}
