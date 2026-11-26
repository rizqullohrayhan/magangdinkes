<?php

namespace App\Http\Requests\Intern;

use App\Enums\LeaveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'intern';
    }

    public function rules(): array
    {
        return ['type' => ['required', Rule::enum(LeaveType::class)], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'reason' => ['required', 'string', 'max:5000'], 'attachment' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048']];
    }
}
