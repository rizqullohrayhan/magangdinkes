<?php

namespace App\Services;

use App\Models\Placement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class AttendanceCaptureToken
{
    public function issue(int $userId, Placement $placement, string $type, Carbon $now): string
    {
        $token = bin2hex(random_bytes(32));
        if (! Cache::put($this->key($token), $this->context($userId, $placement, $type, $now), $now->copy()->addMinutes(5))) {
            throw ValidationException::withMessages(['capture_token' => 'Token kamera tidak tersedia. Aktifkan kamera kembali.']);
        }

        return $token;
    }

    public function consume(?string $token, int $userId, Placement $placement, string $type, Carbon $now): void
    {
        if (! $token || ! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $this->invalid();
        }

        $key = $this->key($token);
        $expected = $this->context($userId, $placement, $type, $now);
        $consumed = Cache::lock($key.':lock', 10)->get(function () use ($key, $expected): bool {
            if (Cache::get($key) !== $expected) {
                return false;
            }

            return Cache::forget($key);
        });
        if (! $consumed) {
            $this->invalid();
        }
    }

    private function key(string $token): string
    {
        return 'attendance-capture:'.hash('sha256', $token);
    }

    private function context(int $userId, Placement $placement, string $type, Carbon $now): array
    {
        return [$userId, $placement->id, $type, $now->toDateString()];
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['capture_token' => 'Ambil foto ulang']);
    }
}
