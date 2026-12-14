<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

/** Validates cancellation details for SDMK's placement action. */
class CancelPlacementRequest extends FormRequest
{
    /** @return bool Whether the actor may change this placement. */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('placement')) ?? false;
    }

    /** @return array<string, list<string>> Require a reason and a current or past effective date. */
    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', 'max:2000'],
            'cancellation_effective_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> Localized field labels. */
    public function attributes(): array
    {
        return ['cancellation_reason' => 'alasan pembatalan', 'cancellation_effective_date' => 'tanggal efektif'];
    }
}
