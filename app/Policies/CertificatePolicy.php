<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Certificate;
use App\Models\User;

class CertificatePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::HR_ADMIN, UserRole::EXECUTIVE, UserRole::INTERN], true);
    }

    public function view(User $user, Certificate $certificate): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::INTERN => $user->intern !== null && $certificate->placement?->intern_id === $user->intern->id,
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function revoke(User $user, Certificate $certificate): bool
    {
        return $this->create($user);
    }

    public function downloadForHr(User $user, Certificate $certificate): bool
    {
        return $this->create($user);
    }

    public function issue(User $user, Certificate $certificate): bool
    {
        return $this->create($user);
    }
}
