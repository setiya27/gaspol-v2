<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\DocumentVersion;
use App\Models\Publication;
use App\Models\ReadinessItem;
use App\Models\Registration;
use App\Models\SupervisionLog;
use App\Models\User;

class DocumentVersionPolicy
{
    public function download(User $user, DocumentVersion $document): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminProdi->value, UserRole::Kaprodi->value])) {
            return true;
        }

        if ($user->hasRole(UserRole::Mahasiswa->value)) {
            if ($document->uploaded_by === $user->id) {
                return true;
            }

            if ($document->participant?->student?->user_id === $user->id) {
                return true;
            }

            $documentable = $document->documentable;
            if ($documentable instanceof Registration && $documentable->student?->user_id === $user->id) {
                return true;
            }

            if ($documentable instanceof SupervisionLog && $documentable->participant?->student?->user_id === $user->id) {
                return true;
            }

            if ($documentable instanceof Publication && $documentable->participant?->student?->user_id === $user->id) {
                return true;
            }

            if ($documentable instanceof ReadinessItem && $documentable->checklist?->participant?->student?->user_id === $user->id) {
                return true;
            }
        }

        if ($user->hasRole(UserRole::DosenPembimbing->value)) {
            if ($document->participant?->isSupervisedBy($user)) {
                return true;
            }

            $documentable = $document->documentable;
            if ($documentable instanceof SupervisionLog && $documentable->participant?->isSupervisedBy($user)) {
                return true;
            }

            if ($documentable instanceof Publication && $documentable->participant?->isSupervisedBy($user)) {
                return true;
            }

            if ($documentable instanceof ReadinessItem && $documentable->checklist?->participant?->isSupervisedBy($user)) {
                return true;
            }
        }

        return false;
    }
}
