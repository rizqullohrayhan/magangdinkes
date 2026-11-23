<?php

namespace App\Support;

/** Captcha penjumlahan berbasis session. Ganti dengan Cloudflare Turnstile / reCAPTCHA untuk produksi. */
class Captcha
{
    public static function make(): string
    {
        $a = random_int(2, 9); $b = random_int(2, 9);
        session(['captcha_answer' => $a + $b]);
        return "$a + $b = ?";
    }

    public static function check(mixed $value): bool
    {
        $ok = (int) $value === (int) session('captcha_answer', -1);
        session()->forget('captcha_answer');
        return $ok;
    }
}
