<?php

namespace Database\Factories;

use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a dated capacity window for a subdivision.
 *
 * @extends Factory<SubdivisionQuota>
 */
class SubdivisionQuotaFactory extends Factory
{
    /** Return the default attributes for a dated capacity window for a subdivision. */
    public function definition(): array
    {
        return [
            'subdivision_id' => Subdivision::factory(),
            'period_start' => now()->startOfQuarter()->toDateString(),
            'period_end' => now()->endOfQuarter()->toDateString(),
            'quota' => fake()->numberBetween(2, 10),
        ];
    }
}
