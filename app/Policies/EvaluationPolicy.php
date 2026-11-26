<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\GradeComponent;
use App\Models\User;

class EvaluationPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, UserRole::cases(), true);
    }

    public function view(User $user, Evaluation $evaluation): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $evaluation->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $evaluation->placement?->intern_id === $user->intern->id,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::SUPERVISOR
            && $user->supervisor !== null
            && abs((float) GradeComponent::query()->active()->sum('weight') - 100) < 0.01;
    }

    public function update(User $user, Evaluation $evaluation): bool
    {
        return $user->role === UserRole::SUPERVISOR
            && $user->supervisor !== null
            && $evaluation->locked_at === null
            && $evaluation->placement?->supervisor_id === $user->supervisor->id;
    }

    public function lock(User $user, Evaluation $evaluation): bool
    {
        return $this->update($user, $evaluation);
    }

    public function unlock(User $user, Evaluation $evaluation): bool
    {
        return $user->role === UserRole::HR_ADMIN && $evaluation->locked_at !== null;
    }
}
