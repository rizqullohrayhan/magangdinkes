<?php

namespace App\Http\Requests\Hr;

use App\Models\Certificate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates SDMK draft certificate batch selection through CertificatePolicy. */
class BulkCertificateDraftRequest extends FormRequest
{
    /**
     * Use CertificatePolicy create for the certificate model.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Certificate::class);
    }

    /**
     * Require an array of up to 200 positive IDs unless select_all is enabled. Accept optional status and
     * search filters.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => [Rule::requiredIf(/** Require explicit placement IDs when filtered selection is disabled. */ fn () => ! $this->boolean('select_all')), 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'min:1'],
            'select_all' => ['sometimes', 'boolean'],
            'filter.search' => ['nullable', 'string', 'max:100'],
            'filter.status' => ['nullable', 'string', 'max:20'],
        ];
    }
}
