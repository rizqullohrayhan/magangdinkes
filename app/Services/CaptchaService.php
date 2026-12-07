<?php

namespace App\Services;

use App\Rules\CaptchaRule;
use Illuminate\Support\Facades\Http;

/** Supplies public form CAPTCHA validation through session-backed arithmetic or Cloudflare Turnstile. */
class CaptchaService
{
    public const SESSION_KEY = 'captcha_answer';

    /**
     * Return the configured CAPTCHA driver name, defaulting to math.
     *
     * @return string
     */
    public function driver(): string
    {
        return (string) config('captcha.driver', 'math');
    }

    /**
     * Check whether the configured driver is Turnstile.
     *
     * @return bool
     */
    public function isTurnstile(): bool
    {
        return $this->driver() === 'turnstile';
    }

    /**
     * Select the form field expected by the configured CAPTCHA driver.
     *
     * @return string
     */
    public function fieldName(): string
    {
        return $this->isTurnstile() ? 'cf-turnstile-response' : 'captcha';
    }

    /**
     * Return the required-field and CaptchaRule checks for public form requests.
     *
     * @return array<int, mixed>
     */
    public function rules(): array
    {
        return ['required', new CaptchaRule];
    }

    /**
     * Generate two random operands from 2 through 9, store their sum in session and return the addition
     * prompt.
     *
     * @return string
     * @throws \Random\RandomException If the secure random generator fails.
     */
    public function generateChallenge(): string
    {
        $a = random_int(2, 9);
        $b = random_int(2, 9);
        session([self::SESSION_KEY => $a + $b]);

        return "{$a} + {$b} = ?";
    }

    /**
     * Delegate verification to the configured driver. Math consumes an existing challenge; Turnstile may
     * send the token and client IP to its verification endpoint.
     *
     * @param mixed $value Math answer or Turnstile token for the configured driver.
     * @param string|null $ip Client IP forwarded to the Turnstile verifier when supplied.
     * @return bool
     * @throws \Illuminate\Http\Client\ConnectionException If the Turnstile request cannot connect.
     */
    public function verify(mixed $value, ?string $ip = null): bool
    {
        if ($this->isTurnstile()) {
            return $this->verifyTurnstile($value, $ip);
        }

        return $this->verifyMath($value);
    }

    /**
     * Return false when no challenge exists. Otherwise remove the stored answer before checking numeric
     * input by integer comparison.
     *
     * @param mixed $value Candidate response checked with PHP numeric and integer comparison.
     * @return bool
     */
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

    /**
     * Require a configured secret and nonblank string token. POST it and the optional IP with a
     * five-second timeout and accept only a successful response with boolean success true.
     *
     * @param mixed $token Response token returned by the CAPTCHA widget; must be a nonblank string.
     * @param string|null $ip Client IP forwarded to the Turnstile verifier when supplied.
     * @return bool
     * @throws \Illuminate\Http\Client\ConnectionException If the Turnstile request cannot connect.
     */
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
