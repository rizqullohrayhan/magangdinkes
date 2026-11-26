<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, UserRole::cases(), true);
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $leaveRequest->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $leaveRequest->placement?->intern_id === $user->intern->id,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::INTERN && $user->intern !== null;
    }

    public function process(User $user, LeaveRequest $leaveRequest): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $leaveRequest->placement?->supervisor_id === $user->supervisor->id,
            default => false,
        };
    }
}
