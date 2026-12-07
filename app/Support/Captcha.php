<?php

namespace App\Support;

use App\Services\CaptchaService;

/** Provides the compatibility entry points for CaptchaService used by public CAPTCHA consumers. */
class Captcha
{
    /**
     * Generate a math prompt and replace the expected answer in the session.
     *
     * @return string The addition prompt shown to the visitor.
     * @throws \Random\RandomException If secure randomness is unavailable.
     */
    public static function make(): string
    {
        return app(CaptchaService::class)->generateChallenge();
    }

    /**
     * Check the response with the configured CAPTCHA driver.
     *
     * Math verification consumes the stored session answer when present.
     * Turnstile can send the token and IP to the configured verification endpoint.
     *
     * @param mixed $value Math answer or Turnstile response token.
     * @param string|null $ip Client IP forwarded to Turnstile when supplied.
     * @return bool Whether the configured check succeeded.
     * @throws \Illuminate\Http\Client\ConnectionException If the Turnstile request cannot connect.
     */
    public static function check(mixed $value, ?string $ip = null): bool
    {
        return app(CaptchaService::class)->verify($value, $ip);
    }
}
