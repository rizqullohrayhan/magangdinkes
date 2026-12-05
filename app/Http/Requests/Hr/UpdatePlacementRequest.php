<?php

namespace App\Http\Requests\Hr;

class UpdatePlacementRequest extends AcceptApplicationRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('placement')) ?? false;
    }

    public function rules(): array
    {
        return $this->placementRules();
    }
}
