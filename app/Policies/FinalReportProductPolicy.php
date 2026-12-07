<?php

namespace App\Policies;

use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Models\FinalReportProduct;
use App\Models\Placement;
use App\Models\User;

/** Gates placement deliverable access and intern edits in the final report product routes. */
class FinalReportProductPolicy
{
    /**
     * Allow the owning intern and assigned supervisor to view a placement's product.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param FinalReportProduct $product Existing final report product targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, FinalReportProduct $product): bool
    {
        return match ($user->role) {
            UserRole::INTERN => $user->intern !== null && $user->intern->id === $product->placement?->intern_id,
            UserRole::SUPERVISOR => $user->supervisor !== null && $user->supervisor->id === $product->placement?->supervisor_id,
            default => false,
        };
    }

    /**
     * Allow an intern to add products to their own active placement.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Placement $placement Existing placement targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function create(User $user, Placement $placement): bool
    {
        return $user->role === UserRole::INTERN && $user->intern?->id === $placement->intern_id
            && $placement->status === PlacementStatus::ACTIVE;
    }

    /**
     * Allow the owning intern to edit a product only if it still belongs to an active placement.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param FinalReportProduct $product Existing final report product targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function update(User $user, FinalReportProduct $product): bool
    {
        return $product->placement !== null && $this->create($user, $product->placement);
    }
}
