<?php

namespace App\Http\Requests\Public;

use App\Services\CaptchaService;
use Illuminate\Foundation\Http\FormRequest;

/** Validates the public application tracking form and CAPTCHA. */
class LookupApplicationRequest extends FormRequest
{
    /**
     * Allow access to public lookup validation.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Require an uppercase PKL code with a four-digit year and six suffix characters from the tracking
     * generator alphabet, plus the configured CAPTCHA field.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $captcha = app(CaptchaService::class);

        return [
            'tracking_code' => ['required', 'string', 'regex:/^PKL-[0-9]{4}-[A-HJ-NP-Z2-9]{6}$/'],
            $captcha->fieldName() => $captcha->rules(),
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
            'tracking_code.regex' => 'Format kode pelacakan tidak valid.',
        ];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['tracking_code' => 'kode pelacakan'];
    }
}
