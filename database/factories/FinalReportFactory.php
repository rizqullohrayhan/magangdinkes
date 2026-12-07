<?php

namespace Database\Factories;

use App\Enums\FinalReportStatus;
use App\Models\FinalReport;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a versioned placement report with review states.
 *
 * @extends Factory<FinalReport>
 */
class FinalReportFactory extends Factory
{
    /** Return the default attributes for a versioned placement report with review states. */
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'version' => 1,
            'file_path' => 'final-reports/laporan-akhir-v1.pdf',
            'status' => FinalReportStatus::SUBMITTED,
            'revision_note' => null,
            'submitted_at' => now(),
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    /** Set submitted status with the fixture's submission fields. */
    public function submitted(): static
    {
        return $this->state(/** Set submitted status with the fixture's submission fields. */ fn (array $attributes) => [
            'status' => FinalReportStatus::SUBMITTED,
        ]);
    }

    /** Set the report status to revision and supply reviewer metadata. */
    public function revision(): static
    {
        return $this->state(/** Set the report status to revision and supply reviewer metadata. */ fn (array $attributes) => [
            'status' => FinalReportStatus::REVISION,
            'revision_note' => 'Lengkapi bab kesimpulan dan lampiran dokumentasi.',
            'reviewed_by' => User::factory()->supervisor(),
            'reviewed_at' => now(),
        ]);
    }

    /** Set approved status and the relevant review fields. */
    public function approved(): static
    {
        return $this->state(/** Set approved status and the relevant review fields. */ fn (array $attributes) => [
            'status' => FinalReportStatus::APPROVED,
            'revision_note' => null,
            'reviewed_by' => User::factory()->supervisor(),
            'reviewed_at' => now(),
        ]);
    }
}
