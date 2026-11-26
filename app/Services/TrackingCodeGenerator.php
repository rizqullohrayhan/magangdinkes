<?php

namespace App\Services;

use App\Models\Application;

class TrackingCodeGenerator
{
    // Tanpa karakter yang mirip: 0/O, 1/I/L
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Format: PKL-YYYY-XXXXXX.
     */
    public function generate(int $length = 6): string
    {
        do {
            $code = 'PKL-'.now()->format('Y').'-'.$this->randomPart($length);
        } while (Application::where('tracking_code', $code)->exists());

        return $code;
    }

    private function randomPart(int $length): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $result = '';

        for ($i = 0; $i < $length; $i++) {
            $result .= self::ALPHABET[random_int(0, $max)];
        }

        return $result;
    }
}
