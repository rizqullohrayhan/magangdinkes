<?php

namespace App\Http\Requests\Supervisor;

use Illuminate\Foundation\Http\FormRequest;

/** Validates the placement selected for supervisor project membership. */
class ProjectMemberRequest extends FormRequest
{
    /**
     * Require supervisor.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

    /**
     * Require an existing placement ID. SupervisorPortalService checks active status, assignment and
     * subdivision.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['placement_id' => ['required', 'integer', 'exists:placements,id']];
    }
}
