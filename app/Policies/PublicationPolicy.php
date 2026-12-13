<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\User;

class PublicationPolicy
{
    public function view(User $user, Publication $publication): bool
    {
        if ($user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::AdminProdi->value,
            UserRole::Kaprodi->value,
            UserRole::PimpinanFakultas->value,
        ])) {
            return true;
        }

        if ($user->hasRole(UserRole::Mahasiswa->value)) {
            return $publication->participant?->student?->user_id === $user->id;
        }

        if ($user->hasRole(UserRole::DosenPembimbing->value)) {
            return $publication->participant?->isSupervisedBy($user) ?? false;
        }

        return false;
    }

    public function update(User $user, Publication $publication): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value])) {
            return true;
        }

        return $user->hasRole(UserRole::Mahasiswa->value)
            && $publication->participant?->student?->user_id === $user->id;
    }

    public function updateStatus(User $user, Publication $publication): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value])) {
            return true;
        }

        if ($user->hasRole(UserRole::Mahasiswa->value)) {
            return $publication->participant?->student?->user_id === $user->id;
        }

        if ($user->hasRole(UserRole::DosenPembimbing->value)) {
            return $publication->participant?->isActivelySupervisedBy($user) ?? false;
        }

        return false;
    }

    public function uploadDocument(User $user, Publication $publication): bool
    {
        return $this->updateStatus($user, $publication);
    }
}
