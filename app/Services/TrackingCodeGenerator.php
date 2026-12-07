<?php

namespace App\Services;

use App\Models\Application;

/** Creates public tracking codes for application creation hooks. */
class TrackingCodeGenerator
{
    // Exclude lookalike characters 0/O and 1/I/L for manual entry.
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Build PKL-YYYY- followed by random characters and retry while the code exists in applications. The
     * lookup alone does not reserve the code.
     *
     * @param int $length Number of random characters in the tracking code suffix.
     * @return string
     * @throws \Random\RandomException If the secure random generator fails.
     */
    public function generate(int $length = 6): string
    {
        do {
            $code = 'PKL-'.now()->format('Y').'-'.$this->randomPart($length);
        } while (Application::where('tracking_code', $code)->exists());

        return $code;
    }

    /**
     * Draw each character independently with secure randomness from the alphabet that excludes lookalike
     * characters.
     *
     * @param int $length Number of random characters in the tracking code suffix.
     * @return string
     * @throws \Random\RandomException If the secure random generator fails.
     */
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
