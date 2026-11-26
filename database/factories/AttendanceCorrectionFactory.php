<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceCorrection>
 */
class AttendanceCorrectionFactory extends Factory
{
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
            'note' => 'Koreksi disetujui sesuai bukti aktivitas.',
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApprovalStatus::REJECTED,
            'processed_by' => User::factory()->supervisor(),
            'processed_at' => now(),
            'note' => 'Jam pulang tidak sesuai catatan kegiatan.',
        ]);
    }
}
