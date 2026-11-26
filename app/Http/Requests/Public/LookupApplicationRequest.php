<?php

namespace App\Http\Requests\Public;

use App\Services\CaptchaService;
use Illuminate\Foundation\Http\FormRequest;

class LookupApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $captcha = app(CaptchaService::class);

        return [
            'tracking_code' => ['required', 'string', 'regex:/^PKL-[0-9]{4}-[A-HJ-NP-Z2-9]{6}$/'],
            $captcha->fieldName() => $captcha->rules(),
        ];
    }

    public function messages(): array
    {
        return [
            'tracking_code.regex' => 'Format kode pelacakan tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return ['tracking_code' => 'kode pelacakan'];
    }
}
