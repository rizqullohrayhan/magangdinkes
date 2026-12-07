<?php

return [
    /*
     * Select session-backed arithmetic or Cloudflare Turnstile for public form verification.
     */
    'driver' => env('CAPTCHA_DRIVER', 'math'),

    // The browser uses site_key; CaptchaService verifies responses with secret_key and verify_url.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY', ''),
        'secret_key' => env('TURNSTILE_SECRET_KEY', ''),
        'verify_url' => env('TURNSTILE_VERIFY_URL', 'https://challenges.cloudflare.com/turnstile/v0/siteverify'),
    ],
];
