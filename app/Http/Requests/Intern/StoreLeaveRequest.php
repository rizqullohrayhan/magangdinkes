<?php

namespace App\Http\Requests\Intern;

use App\Enums\LeaveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates an intern permission or sick leave request. */
class StoreLeaveRequest extends FormRequest
{
    /**
     * Require intern.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'intern';
    }

    /**
     * Require a valid leave type, ordered dates allowing a same-day request, a reason and a PDF, JPEG or
     * PNG attachment up to 2 MiB.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['type' => ['required', Rule::enum(LeaveType::class)], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'reason' => ['required', 'string', 'max:5000'], 'attachment' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048']];
    }
}
