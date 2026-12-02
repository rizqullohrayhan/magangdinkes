<?php

namespace App\Http\Requests\Supervisor;

use App\Http\Requests\Concerns\FlashesOpenTaskOnValidationFailure;
use Illuminate\Foundation\Http\FormRequest;

class TaskCommentRequest extends FormRequest
{
    use FlashesOpenTaskOnValidationFailure;

    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:5000']];
    }
}
