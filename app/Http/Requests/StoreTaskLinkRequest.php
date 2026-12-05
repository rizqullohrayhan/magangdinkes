<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\FlashesOpenTaskOnValidationFailure;
use App\Rules\HttpLink;
use Illuminate\Foundation\Http\FormRequest;

class StoreTaskLinkRequest extends FormRequest
{
    use FlashesOpenTaskOnValidationFailure;

    public function authorize(): bool
    {
        return $this->user()?->can('addLink', $this->route('task')) ?? false;
    }

    public function rules(): array
    {
        return [
            'url' => ['bail', 'required', 'string', 'max:2048', new HttpLink],
            'label' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['url' => 'tautan', 'label' => 'label tautan'];
    }
}
