<?php

namespace App\Http\Requests\Hr;

use App\Models\Certificate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkCertificateDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Certificate::class);
    }

    public function rules(): array
    {
        return [
            'ids' => [Rule::requiredIf(fn () => ! $this->boolean('select_all')), 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'min:1'],
            'select_all' => ['sometimes', 'boolean'],
            'filter.search' => ['nullable', 'string', 'max:100'],
            'filter.status' => ['nullable', 'string', 'max:20'],
        ];
    }
}
