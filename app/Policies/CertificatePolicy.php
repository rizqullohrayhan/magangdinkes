<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Certificate;
use App\Models\User;

class CertificatePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, UserRole::cases(), true);
    }

    public function view(User $user, Certificate $certificate): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $certificate->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $certificate->placement?->intern_id === $user->intern->id,
        };
    }

    public function request(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function approve(User $user, Certificate $certificate): bool
    {
        return $user->role === UserRole::EXECUTIVE;
    }

    public function reject(User $user, Certificate $certificate): bool
    {
        return $user->role === UserRole::EXECUTIVE;
    }

    public function revoke(User $user, Certificate $certificate): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function downloadForHr(User $user, Certificate $certificate): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function issue(User $user, Certificate $certificate): bool
    {
        return in_array($user->role, [UserRole::HR_ADMIN, UserRole::EXECUTIVE], true);
    }
}
