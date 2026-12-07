<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Validates public login and authenticates active users through Laravel Auth and RateLimiter. */
class LoginRequest extends FormRequest
{
    /**
     * Allow access to public credential validation.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate credentials, the optional remember flag and the configured CAPTCHA field and rules.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $captcha = app(CaptchaService::class);

        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
            $captcha->fieldName() => $captcha->rules(),
        ];
    }

    /**
     * Check the per-email and IP throttle and look up the supplied address. Count incorrect credentials
     * and inactive accounts as failures. Log in active users with the remember flag and clear their
     * throttle bucket.
     *
     * @return void
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $user = User::query()
            ->where('email', $this->string('email')->toString())
            ->first();

        if ($user === null || ! Hash::check($this->string('password')->toString(), $user->password)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        if (! $user->is_active) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.inactive'),
            ]);
        }

        Auth::login($user, $this->boolean('remember'));
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Emit the Lockout event and reject authentication when the per-email and IP key has reached five
     * attempts.
     *
     * @return void
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
            ]),
        ]);
    }

    /**
     * Build the rate limiter key from the lowercased transliterated email and requester IP.
     *
     * @return string
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')->toString()) . '|' . $this->ip());
    }
}
