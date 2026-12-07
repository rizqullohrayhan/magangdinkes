<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a placement attendance correction with decision variants.
 *
 * @extends Factory<AttendanceCorrection>
 */
class AttendanceCorrectionFactory extends Factory
{
    /** Return the default attributes for a placement attendance correction with decision variants. */
    public function definition(): array
    {
        $date = now()->toDateString();

        return [
            'attendance_id' => Attendance::factory(),
            'reason' => 'Lupa melakukan presensi pulang karena rapat di aula.',
            'proposed_check_in_at' => "{$date} 07:55:00",
            'proposed_check_out_at' => "{$date} 16:00:00",
            'status' => ApprovalStatus::PENDING,
            'processed_by' => null,
            'processed_at' => null,
            'note' => null,
        ];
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
            'note' => 'Koreksi disetujui sesuai bukti aktivitas.',
        ]);
    }

    /** Set rejected status and supporting decision fields. */
    public function rejected(): static
    {
        return $this->state(/** Set rejected status and supporting decision fields. */ fn (array $attributes) => [
            'status' => ApprovalStatus::REJECTED,
            'processed_by' => User::factory()->supervisor(),
            'processed_at' => now(),
            'note' => 'Jam pulang tidak sesuai catatan kegiatan.',
        ]);
    }
}
