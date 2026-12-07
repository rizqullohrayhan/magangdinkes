<?php

namespace App\Http\Requests\Supervisor;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Rules\HttpLink;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates project creation and editing for the supervisor portal. */
class ProjectRequest extends FormRequest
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
     * Validate optional HTTP(S) tracking URL, ordered dates and project status. When a planning item is
     * provided, require an active item or the currently linked inactive item.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $currentRenstraItemId = $project instanceof Project ? $project->renstra_item_id : null;

        return [
            'tracking_url' => ['nullable', 'string', 'max:2048', new HttpLink],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'renstra_item_id' => [
                'nullable',
                'integer',
                Rule::exists('renstra_items', 'id')->where(/** Accept active planning items and allow the previously linked item to remain. */ function (Builder $query) use ($currentRenstraItemId): void {
                    $query->where('is_active', true);

                    if ($currentRenstraItemId !== null) {
                        $query->orWhere('id', $currentRenstraItemId);
                    }
                }),
            ],
        ];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'renstra_item_id' => 'isian Renstra',
        ];
    }
}
