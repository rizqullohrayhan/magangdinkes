<?php

namespace Database\Factories;

use App\Models\AttendanceLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceLocation>
 */
class AttendanceLocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subdivision_id' => null,
            'name' => 'Lokasi Presensi '.fake()->city(),
            'address' => fake()->address(),
            'latitude' => -7.3198700,
            'longitude' => 112.7327000,
            'radius_m' => 100,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
