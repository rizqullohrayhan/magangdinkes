<?php

namespace App\Policies;

use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Models\FinalReportProduct;
use App\Models\Placement;
use App\Models\User;

class FinalReportProductPolicy
{
    public function view(User $user, FinalReportProduct $product): bool
    {
        return match ($user->role) {
            UserRole::INTERN => $user->intern !== null && $user->intern->id === $product->placement?->intern_id,
            UserRole::SUPERVISOR => $user->supervisor !== null && $user->supervisor->id === $product->placement?->supervisor_id,
            default => false,
        };
    }

    public function create(User $user, Placement $placement): bool
    {
        return $user->role === UserRole::INTERN && $user->intern?->id === $placement->intern_id
            && $placement->status === PlacementStatus::ACTIVE;
    }

    public function update(User $user, FinalReportProduct $product): bool
    {
        return $product->placement !== null && $this->create($user, $product->placement);
    }
}
