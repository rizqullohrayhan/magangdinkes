<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->user()?->role?->value;
        $module = (string) ($this->route('module') ?? 'applications');

        if ($module === 'applications') {
            return $role === 'hr_admin';
        }

        return $role === 'supervisor';
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('select_all')) {
            $this->merge(['select_all' => $this->boolean('select_all')]);
        }
    }

    public function rules(): array
    {
        $module = (string) ($this->route('module') ?? 'applications');

        return [
            'decision' => ['required', Rule::in($module === 'applications' ? ['reject'] : ['approve', 'reject'])],
            'ids' => [Rule::requiredIf(fn () => ! $this->boolean('select_all')), 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'distinct'],
            'select_all' => ['sometimes', 'boolean'],
            'filter' => ['sometimes', 'array'],
            'filter.status' => ['nullable', 'string', 'max:30'],
            'filter.search' => ['nullable', 'string', 'max:100'],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:2000'],
        ];
    }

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
