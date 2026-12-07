<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates application rejection and supervisor review batches consumed by BulkDecisionService. */
class BulkActionRequest extends FormRequest
{
    /**
     * Require hr_admin for applications and supervisor for other module route values.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        $role = $this->user()?->role?->value;
        $module = (string) ($this->route('module') ?? 'applications');

        if ($module === 'applications') {
            return $role === 'hr_admin';
        }

        return $role === 'supervisor';
    }

    /**
     * Normalize the supplied select_all value to a boolean while preserving omission.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('select_all')) {
            $this->merge(['select_all' => $this->boolean('select_all')]);
        }
    }

    /**
     * Require distinct explicit IDs when select_all is off, with at most 200 IDs. Application batches
     * allow rejection only. Other modules allow approval or rejection, and rejection requires a reason.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $module = (string) ($this->route('module') ?? 'applications');

        return [
            'decision' => ['required', Rule::in($module === 'applications' ? ['reject'] : ['approve', 'reject'])],
            'ids' => [Rule::requiredIf(/** Require explicit record IDs when filtered selection is disabled. */ fn () => ! $this->boolean('select_all')), 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'distinct'],
            'select_all' => ['sometimes', 'boolean'],
            'filter' => ['sometimes', 'array'],
            'filter.status' => ['nullable', 'string', 'max:30'],
            'filter.search' => ['nullable', 'string', 'max:100'],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Pilih keputusan yang akan diterapkan.',
            'decision.in' => 'Keputusan yang dipilih tidak valid untuk modul ini.',
            'ids.required' => 'Pilih minimal satu data.',
            'ids.min' => 'Pilih minimal satu data.',
            'ids.max' => 'Maksimal 200 data dapat diproses dalam satu aksi.',
            'ids.*.distinct' => 'Pilihan data tidak boleh berulang.',
            'reason.required_if' => 'Alasan wajib diisi untuk penolakan.',
        ];
    }
}
