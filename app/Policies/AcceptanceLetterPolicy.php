<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\LetterStatus;
use App\Enums\UserRole;
use App\Models\AcceptanceLetter;
use App\Models\User;

/** Authorizes SDMK letter management and access to issued acceptance letters. */
class AcceptanceLetterPolicy
{
    /**
     * Allow only hr_admin to manage acceptance letters.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function manage(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    /**
     * Allow issued letter downloads by hr_admin or an accepted application_member linked to the intern account.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param AcceptanceLetter $letter Existing acceptance letter targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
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
