<?php

namespace Database\Factories;

use App\Enums\FinalReportStatus;
use App\Models\FinalReport;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinalReport>
 */
class FinalReportFactory extends Factory
{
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

    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FinalReportStatus::SUBMITTED,
        ]);
    }

    public function revision(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FinalReportStatus::REVISION,
            'revision_note' => 'Lengkapi bab kesimpulan dan lampiran dokumentasi.',
            'reviewed_by' => User::factory()->supervisor(),
            'reviewed_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FinalReportStatus::APPROVED,
            'revision_note' => null,
            'reviewed_by' => User::factory()->supervisor(),
            'reviewed_at' => now(),
        ]);
    }
}
