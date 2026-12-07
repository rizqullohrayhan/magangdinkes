<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Validates an absolute HTTP or HTTPS link for form input without contacting the destination. */
class HttpLink implements ValidationRule
{
    /**
     * Require a complete HTTP or HTTPS URL for the submitted link.
     *
     * Reject non-string input, ASCII whitespace or control bytes, and backslashes
     * before checking the explicit scheme and PHP URL validator.
     *
     * @param string $attribute Field name supplied by the validator.
     * @param mixed $value Candidate absolute URL.
     * @param Closure $fail Validator callback invoked when the URL is invalid.
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/[\x00-\x20\x7f\\\\]/', $value)
            || ! preg_match('~\Ahttps?://~iD', $value)
            || filter_var($value, FILTER_VALIDATE_URL) === false) {
            $fail('Gunakan URL lengkap dengan skema http:// atau https://.');
        }
    }
}
