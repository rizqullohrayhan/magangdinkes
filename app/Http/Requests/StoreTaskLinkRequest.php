<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\FlashesOpenTaskOnValidationFailure;
use App\Rules\HttpLink;
use Illuminate\Foundation\Http\FormRequest;

/** Validates links added to tasks by eligible interns and supervisors using TaskPolicy. */
class StoreTaskLinkRequest extends FormRequest
{
    use FlashesOpenTaskOnValidationFailure;

    /**
     * Use TaskPolicy addLink on the route task.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->can('addLink', $this->route('task')) ?? false;
    }

    /**
     * Require a full HTTP or HTTPS URL through HttpLink and allow an optional label.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'url' => ['bail', 'required', 'string', 'max:2048', new HttpLink],
            'label' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['url' => 'tautan', 'label' => 'label tautan'];
    }
}
