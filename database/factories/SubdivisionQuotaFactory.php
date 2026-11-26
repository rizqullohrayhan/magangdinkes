<?php

namespace Database\Factories;

use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubdivisionQuota>
 */
class SubdivisionQuotaFactory extends Factory
{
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
