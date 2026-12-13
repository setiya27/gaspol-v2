<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Participant;
use App\Models\User;

class ParticipantPolicy
{
    public function view(User $user, Participant $participant): bool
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
            return $participant->student?->user_id === $user->id;
        }

        if ($user->hasRole(UserRole::DosenPembimbing->value)) {
            return $participant->isSupervisedBy($user);
        }

        return false;
    }

    public function updateStatus(User $user, Participant $participant): bool
    {
        return $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::AdminProdi->value,
            UserRole::Kaprodi->value,
        ]);
    }
}
