<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ReadinessChecklist;
use App\Models\User;

class ReadinessChecklistPolicy
{
    public function view(User $user, ReadinessChecklist $checklist): bool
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
            return $checklist->participant?->student?->user_id === $user->id;
        }

        if ($user->hasRole(UserRole::DosenPembimbing->value)) {
            return $checklist->participant?->isSupervisedBy($user) ?? false;
        }

        return false;
    }

    public function uploadEvidence(User $user, ReadinessChecklist $checklist): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value])) {
            return true;
        }

        return $user->hasRole(UserRole::Mahasiswa->value)
            && $checklist->participant?->student?->user_id === $user->id;
    }

    public function evaluate(User $user, ReadinessChecklist $checklist): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value])) {
            return true;
        }

        return $user->hasRole(UserRole::DosenPembimbing->value)
            && ($checklist->participant?->isActivelySupervisedBy($user) ?? false);
    }

    public function reportMbkm(User $user, ReadinessChecklist $checklist): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value])) {
            return true;
        }

        return $user->hasRole(UserRole::Mahasiswa->value)
            && $checklist->participant?->student?->user_id === $user->id;
    }
}
