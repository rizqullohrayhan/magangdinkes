<?php

namespace App\Rules;

use App\Services\CaptchaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CaptchaRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! app(CaptchaService::class)->verify($value, request()->ip())) {
            $fail('Verifikasi keamanan (captcha) tidak valid, silakan coba lagi.');
        }
    }
}
