<?php

namespace App\Http\Requests\Hr;

class UpdatePlacementRequest extends AcceptApplicationRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'hr_admin';
    }
}
