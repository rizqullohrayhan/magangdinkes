<?php

namespace App\Services;

use App\Rules\CaptchaRule;
use Illuminate\Support\Facades\Http;

class CaptchaService
{
    public const SESSION_KEY = 'captcha_answer';

    public function driver(): string
    {
        return (string) config('captcha.driver', 'math');
    }

    public function isTurnstile(): bool
    {
        return $this->driver() === 'turnstile';
    }

    public function fieldName(): string
    {
        return $this->isTurnstile() ? 'cf-turnstile-response' : 'captcha';
    }

    /**
     * @return array<int, mixed>
     */
    public function rules(): array
    {
        return ['required', new CaptchaRule];
    }

    public function generateChallenge(): string
    {
        $a = random_int(2, 9);
        $b = random_int(2, 9);
        session([self::SESSION_KEY => $a + $b]);

        return "{$a} + {$b} = ?";
    }

    public function verify(mixed $value, ?string $ip = null): bool
    {
        if ($this->isTurnstile()) {
            return $this->verifyTurnstile($value, $ip);
        }

        return $this->verifyMath($value);
    }

    private function verifyMath(mixed $value): bool
    {
        if (! session()->has(self::SESSION_KEY)) {
            return false;
        }

        $expected = (int) session(self::SESSION_KEY);
        session()->forget(self::SESSION_KEY);

        if ($value === null || $value === '' || ! is_numeric($value)) {
            return false;
        }

        return (int) $value === $expected;
    }

    private function verifyTurnstile(mixed $token, ?string $ip = null): bool
    {
        $secret = (string) config('captcha.turnstile.secret_key', '');
        if ($secret === '' || ! is_string($token) || trim($token) === '') {
            return false;
        }

        $response = Http::asForm()
            ->timeout(5)
            ->post((string) config('captcha.turnstile.verify_url'), [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $ip,
            ]);

        return $response->successful() && $response->json('success') === true;
    }
}
