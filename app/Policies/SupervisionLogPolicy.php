<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SupervisionLog;
use App\Models\User;

class SupervisionLogPolicy
{
    public function view(User $user, SupervisionLog $log): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value, UserRole::Kaprodi->value])) {
            return true;
        }

        if ($user->hasRole(UserRole::Mahasiswa->value)) {
            return $log->participant?->student?->user_id === $user->id;
        }

        if ($user->hasRole(UserRole::DosenPembimbing->value)) {
            return $log->lecturer?->user_id === $user->id
                || ($log->participant?->isSupervisedBy($user) ?? false);
        }

        return false;
    }

    public function update(User $user, SupervisionLog $log): bool
    {
        if ($user->hasRole(UserRole::SuperAdmin->value)) {
            return true;
        }

        return $user->hasRole(UserRole::DosenPembimbing->value)
            && $log->lecturer?->user_id === $user->id;
    }

    public function respond(User $user, SupervisionLog $log): bool
    {
        return $user->hasRole(UserRole::Mahasiswa->value)
            && $log->participant?->student?->user_id === $user->id;
    }
}
