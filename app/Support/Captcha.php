<?php

namespace App\Support;

use App\Services\CaptchaService;

/** Facade kompatibilitas untuk CaptchaService (math session / Cloudflare Turnstile via config). */
class Captcha
{
    public static function make(): string
    {
        return app(CaptchaService::class)->generateChallenge();
    }

    public static function check(mixed $value, ?string $ip = null): bool
    {
        return app(CaptchaService::class)->verify($value, $ip);
    }
}
