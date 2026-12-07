<?php

namespace Database\Factories;

use App\Models\Subdivision;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a supervisor profile linked to its user and subdivision.
 *
 * @extends Factory<Supervisor>
 */
class SupervisorFactory extends Factory
{
    /** Return the default attributes for a supervisor profile linked to its user and subdivision. */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->supervisor(),
            'subdivision_id' => Subdivision::factory(),
            'employee_number' => fake()->numerify('198####### ########'),
            'position' => 'Pembina Lapangan',
            'phone' => fake()->numerify('08##########'),
        ];
    }
}
