<?php

namespace Database\Factories;

use App\Models\AttendanceLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for an active location with coordinates and an attendance radius.
 *
 * @extends Factory<AttendanceLocation>
 */
class AttendanceLocationFactory extends Factory
{
    /** Return the default attributes for an active location with coordinates and an attendance radius. */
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

    /** Clear the fixture's is_active flag. */
    public function inactive(): static
    {
        return $this->state(/** Clear the fixture's is_active flag. */ fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
