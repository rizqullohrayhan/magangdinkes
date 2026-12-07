<?php

namespace Database\Factories;

use App\Enums\ActivityLogStatus;
use App\Models\ActivityLog;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for daily placement activity with task and validation variants.
 *
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /** Return the default attributes for daily placement activity with task and validation variants. */
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'task_id' => null,
            'date' => now()->toDateString(),
            'start_time' => '08:30:00',
            'end_time' => '12:00:00',
            'description' => fake()->sentence(),
            'status' => ActivityLogStatus::SUBMITTED,
            'supervisor_note' => null,
            'validated_by' => null,
            'validated_at' => null,
        ];
    }

    /** Set the fixture status to draft. */
    public function draft(): static
    {
        return $this->state(/** Set the fixture status to draft. */ fn (array $attributes) => [
            'status' => ActivityLogStatus::DRAFT,
        ]);
    }

    /** Set submitted status with the fixture's submission fields. */
    public function submitted(): static
    {
        return $this->state(/** Set submitted status with the fixture's submission fields. */ fn (array $attributes) => [
            'status' => ActivityLogStatus::SUBMITTED,
        ]);
    }

    /** Set approved status and the relevant review fields. */
    public function approved(): static
    {
        return $this->state(/** Set approved status and the relevant review fields. */ fn (array $attributes) => [
            'status' => ActivityLogStatus::APPROVED,
            'supervisor_note' => 'Aktivitas sesuai target harian.',
            'validated_by' => User::factory()->supervisor(),
            'validated_at' => now(),
        ]);
    }

    /** Set rejected status and supporting decision fields. */
    public function rejected(): static
    {
        return $this->state(/** Set rejected status and supporting decision fields. */ fn (array $attributes) => [
            'status' => ActivityLogStatus::REJECTED,
            'supervisor_note' => 'Mohon lengkapi detail output pekerjaan.',
            'validated_by' => User::factory()->supervisor(),
            'validated_at' => now(),
        ]);
    }
}
