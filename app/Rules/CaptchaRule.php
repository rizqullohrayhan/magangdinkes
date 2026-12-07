<?php

namespace App\Rules;

use App\Services\CaptchaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Validates public form CAPTCHA responses through CaptchaService using the request IP. */
class CaptchaRule implements ValidationRule
{
    /**
     * Check the response before accepting the public form value.
     *
     * Math verification consumes an existing session challenge. Turnstile can
     * send the response and requester IP to the configured verification endpoint.
     *
     * @param string $attribute Field name supplied by the validator.
     * @param mixed $value Submitted math answer or Turnstile token.
     * @param Closure $fail Validator callback invoked on an unsuccessful check.
     * @return void
     * @throws \Illuminate\Http\Client\ConnectionException If the Turnstile request cannot connect.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! app(CaptchaService::class)->verify($value, request()->ip())) {
            $fail('Verifikasi keamanan (captcha) tidak valid, silakan coba lagi.');
        }
    }
}
