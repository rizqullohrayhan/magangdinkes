<?php

namespace Database\Factories;

use App\Enums\PlacementStatus;
use App\Models\Application;
use App\Models\AttendanceLocation;
use App\Models\Intern;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\Supervisor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a placement linking an application, intern, subdivision, supervisor and attendance location.
 *
 * @extends Factory<Placement>
 */
class PlacementFactory extends Factory
{
    /** Return the default attributes for a placement linking an application, intern, subdivision, supervisor and attendance location. */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory()->accepted(),
            'intern_id' => Intern::factory(),
            'subdivision_id' => Subdivision::factory(),
            'supervisor_id' => Supervisor::factory(),
            'attendance_location_id' => AttendanceLocation::factory(),
            'start_date' => now()->subDays(14)->toDateString(),
            'end_date' => now()->addMonths(2)->toDateString(),
            'status' => PlacementStatus::ACTIVE,
        ];
    }

    /** Set the placement status to active. */
    public function active(): static
    {
        return $this->state(/** Set the placement status to active. */ fn (array $attributes) => [
            'status' => PlacementStatus::ACTIVE,
        ]);
    }

    /** Set the fixture status to completed. */
    public function completed(): static
    {
        return $this->state(/** Set the fixture status to completed. */ fn (array $attributes) => [
            'start_date' => now()->subMonths(3)->toDateString(),
            'end_date' => now()->subDays(1)->toDateString(),
            'status' => PlacementStatus::COMPLETED,
        ]);
    }

    /** Set the placement status to cancelled. */
    public function cancelled(): static
    {
        return $this->state(/** Set the placement status to cancelled. */ fn (array $attributes) => [
            'status' => PlacementStatus::CANCELLED,
        ]);
    }
}
