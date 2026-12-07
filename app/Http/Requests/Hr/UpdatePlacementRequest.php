<?php

namespace App\Http\Requests\Hr;

/** Reuses placement validation for SDMK reassignment through PlacementPolicy. */
class UpdatePlacementRequest extends AcceptApplicationRequest
{
    /**
     * Use PlacementPolicy update on the route placement.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('placement')) ?? false;
    }

    /**
     * Reuse flat placement fields and start/end validation without per-member decisions.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->placementRules();
    }
}
