<?php

namespace App\Policies;

use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function view(User $user, Registration $registration): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value, UserRole::Kaprodi->value])) {
            return true;
        }

        return $user->hasRole(UserRole::Mahasiswa->value)
            && $registration->student?->user_id === $user->id;
    }

    public function update(User $user, Registration $registration): bool
    {
        return $user->hasRole(UserRole::Mahasiswa->value)
            && $registration->student?->user_id === $user->id
            && in_array($registration->status, [RegistrationStatus::Submitted, RegistrationStatus::RevisionNeeded], true);
    }

    public function review(User $user, Registration $registration): bool
    {
        return $user->can('registrations.review')
            && in_array($registration->status, [
                RegistrationStatus::Submitted,
                RegistrationStatus::UnderReview,
                RegistrationStatus::RevisionNeeded,
            ], true);
    }

    public function approve(User $user, Registration $registration): bool
    {
        return $user->can('participants.approve')
            && in_array($registration->status, [
                RegistrationStatus::Submitted,
                RegistrationStatus::UnderReview,
                RegistrationStatus::RevisionNeeded,
            ], true);
    }
}
