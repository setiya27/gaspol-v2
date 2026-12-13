<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Consultation;
use App\Models\User;

class ConsultationPolicy
{
    public function view(User $user, Consultation $consultation): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value, UserRole::Kaprodi->value])) {
            return true;
        }

        if ($user->hasRole(UserRole::Mahasiswa->value)) {
            return $consultation->participant?->student?->user_id === $user->id;
        }

        if ($user->hasRole(UserRole::DosenPembimbing->value)) {
            return $consultation->lecturer?->user_id === $user->id;
        }

        return false;
    }

    public function respond(User $user, Consultation $consultation): bool
    {
        if ($user->hasRole(UserRole::SuperAdmin->value)) {
            return true;
        }

        return $user->hasRole(UserRole::DosenPembimbing->value)
            && $consultation->lecturer?->user_id === $user->id;
    }
}
