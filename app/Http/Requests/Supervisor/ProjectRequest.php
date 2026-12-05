<?php

namespace App\Http\Requests\Supervisor;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Rules\HttpLink;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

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
                Rule::exists('renstra_items', 'id')->where(function (Builder $query) use ($currentRenstraItemId): void {
                    $query->where('is_active', true);

                    if ($currentRenstraItemId !== null) {
                        $query->orWhere('id', $currentRenstraItemId);
                    }
                }),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'renstra_item_id' => 'isian Renstra',
        ];
    }
}
