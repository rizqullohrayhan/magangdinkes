<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\LetterStatus;
use App\Enums\UserRole;
use App\Models\AcceptanceLetter;
use App\Models\User;

class AcceptanceLetterPolicy
{
    public function manage(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function downloadFinal(User $user, AcceptanceLetter $letter): bool
    {
        if ($letter->status !== LetterStatus::ISSUED) {
            return false;
        }

        return $this->manage($user) || ($user->role === UserRole::INTERN && $user->intern !== null
            && $letter->application->members()->where('intern_id', $user->intern->id)
                ->where('status', ApplicationStatus::ACCEPTED)->exists());
    }
}
