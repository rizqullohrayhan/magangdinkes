<?php

namespace App\Services;

use App\Models\Placement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/** Issues and consumes short-lived single-use camera tokens for intern attendance. */
class AttendanceCaptureToken
{
    /**
     * Generate a random token and store its user, placement, direction and date context under a hashed
     * key for five minutes.
     *
     * @param int $userId Identifier of the user associated with the operation.
     * @param Placement $placement Placement that owns the records affected by the operation.
     * @param string $type Attendance capture direction, in or out.
     * @param Carbon $now Server timestamp used to derive the attendance date and applicable cutoff.
     * @return string The raw token to present with the capture.
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Random\RandomException If the secure random generator fails.
     */
    public function issue(int $userId, Placement $placement, string $type, Carbon $now): string
    {
        $token = bin2hex(random_bytes(32));
        if (! Cache::put($this->key($token), $this->context($userId, $placement, $type, $now), $now->copy()->addMinutes(5))) {
            throw ValidationException::withMessages(['capture_token' => 'Token kamera tidak tersedia. Aktifkan kamera kembali.']);
        }

        return $token;
    }

    /**
     * Require a lowercase 64-digit hex token and exact context. Compare and delete the cache entry under
     * a ten-second lock, so only one request can consume it. An unavailable lock or mismatched entry
     * fails validation.
     *
     * @param string|null $token Camera capture token, or provider response token for CAPTCHA verification.
     * @param int $userId Identifier of the user associated with the operation.
     * @param Placement $placement Placement that owns the records affected by the operation.
     * @param string $type Attendance capture direction, in or out.
     * @param Carbon $now Server timestamp used to derive the attendance date and applicable cutoff.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    public function consume(?string $token, int $userId, Placement $placement, string $type, Carbon $now): void
    {
        if (! $token || ! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $this->invalid();
        }

        $key = $this->key($token);
        $expected = $this->context($userId, $placement, $type, $now);
        // Keep the context comparison and deletion under one lock to prevent replay.
        $consumed = Cache::lock($key.':lock', 10)->get(/** Compare and forget the cached camera context while holding the single-use lock. */ function () use ($key, $expected): bool {
            if (Cache::get($key) !== $expected) {
                return false;
            }

            return Cache::forget($key);
        });
        if (! $consumed) {
            $this->invalid();
        }
    }

    /**
     * Derive a namespaced SHA-256 cache key without storing the raw token as the key.
     *
     * @param string $token Camera capture token, or provider response token for CAPTCHA verification.
     * @return string
     */
    private function key(string $token): string
    {
        return 'attendance-capture:'.hash('sha256', $token);
    }

    /**
     * Build the ordered cache context used to bind the token to a user, placement, attendance direction
     * and date.
     *
     * @param int $userId Identifier of the user associated with the operation.
     * @param Placement $placement Placement that owns the records affected by the operation.
     * @param string $type Attendance capture direction, in or out.
     * @param Carbon $now Server timestamp used to derive the attendance date and applicable cutoff.
     * @return array{int, int, string, string}
     */
    private function context(int $userId, Placement $placement, string $type, Carbon $now): array
    {
        return [$userId, $placement->id, $type, $now->toDateString()];
    }

    /**
     * Raise the camera recapture validation error for an invalid or spent token.
     *
     * @return never
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function invalid(): never
    {
        throw ValidationException::withMessages(['capture_token' => 'Ambil foto ulang']);
    }
}
