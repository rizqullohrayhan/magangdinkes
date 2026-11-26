<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\FinalReport;
use App\Models\User;

class FinalReportPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, UserRole::cases(), true);
    }

    public function view(User $user, FinalReport $finalReport): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $finalReport->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $finalReport->placement?->intern_id === $user->intern->id,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::INTERN && $user->intern !== null;
    }

    public function review(User $user, FinalReport $finalReport): bool
    {
        return $user->role === UserRole::SUPERVISOR
            && $user->supervisor !== null
            && $finalReport->placement?->supervisor_id === $user->supervisor->id;
    }
}
