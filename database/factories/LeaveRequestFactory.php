<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'type' => LeaveType::PERMISSION,
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'reason' => 'Mengikuti bimbingan skripsi di kampus.',
            'attachment_path' => 'leaves/surat-izin-contoh.pdf',
            'status' => ApprovalStatus::PENDING,
            'processed_by' => null,
            'processed_at' => null,
            'note' => null,
        ];
    }

    public function permission(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => LeaveType::PERMISSION,
        ]);
    }

    public function sick(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => LeaveType::SICK,
            'reason' => 'Sakit demam, melampirkan surat keterangan dokter.',
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApprovalStatus::PENDING,
            'processed_by' => null,
            'processed_at' => null,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApprovalStatus::APPROVED,
            'processed_by' => User::factory()->supervisor(),
            'processed_at' => now(),
            'note' => 'Disetujui pembina.',
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApprovalStatus::REJECTED,
            'processed_by' => User::factory()->supervisor(),
            'processed_at' => now(),
            'note' => 'Lampiran belum lengkap.',
        ]);
    }
}
