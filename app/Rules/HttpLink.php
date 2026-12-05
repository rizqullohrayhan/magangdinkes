<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class HttpLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/[\x00-\x20\x7f\\\\]/', $value)
            || ! preg_match('~\Ahttps?://~iD', $value)
            || filter_var($value, FILTER_VALIDATE_URL) === false) {
            $fail('Gunakan URL lengkap dengan skema http:// atau https://.');
        }
    }
}
