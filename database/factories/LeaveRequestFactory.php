<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a placement leave request with dates, type and attachment.
 *
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /** Return the default attributes for a placement leave request with dates, type and attachment. */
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

    /** Set the leave type to permission. */
    public function permission(): static
    {
        return $this->state(/** Set the leave type to permission. */ fn (array $attributes) => [
            'type' => LeaveType::PERMISSION,
        ]);
    }

    /** Set the leave type to sick. */
    public function sick(): static
    {
        return $this->state(/** Set the leave type to sick. */ fn (array $attributes) => [
            'type' => LeaveType::SICK,
            'reason' => 'Sakit demam, melampirkan surat keterangan dokter.',
        ]);
    }

    /** Set pending status and clear decision metadata. */
    public function pending(): static
    {
        return $this->state(/** Set pending status and clear decision metadata. */ fn (array $attributes) => [
            'status' => ApprovalStatus::PENDING,
            'processed_by' => null,
            'processed_at' => null,
        ]);
    }

    /** Set approved status and the relevant review fields. */
    public function approved(): static
    {
        return $this->state(/** Set approved status and the relevant review fields. */ fn (array $attributes) => [
            'status' => ApprovalStatus::APPROVED,
            'processed_by' => User::factory()->supervisor(),
            'processed_at' => now(),
            'note' => 'Disetujui pembina.',
        ]);
    }

    /** Set rejected status and supporting decision fields. */
    public function rejected(): static
    {
        return $this->state(/** Set rejected status and supporting decision fields. */ fn (array $attributes) => [
            'status' => ApprovalStatus::REJECTED,
            'processed_by' => User::factory()->supervisor(),
            'processed_at' => now(),
            'note' => 'Lampiran belum lengkap.',
        ]);
    }
}
