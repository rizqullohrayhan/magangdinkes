<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        $date = now()->toDateString();

        return [
            'placement_id' => Placement::factory(),
            'date' => $date,
            'check_in_at' => "{$date} 07:50:00",
            'check_out_at' => "{$date} 16:05:00",
            'check_in_photo' => 'attendances/check-in-contoh.jpg',
            'check_out_photo' => 'attendances/check-out-contoh.jpg',
            'check_in_photo_sha256' => null,
            'check_out_photo_sha256' => null,
            'check_in_photo_dhash' => null,
            'check_out_photo_dhash' => null,
            'check_in_latitude' => -7.3198700,
            'check_in_longitude' => 112.7327000,
            'check_out_latitude' => -7.3198800,
            'check_out_longitude' => 112.7327100,
            'check_in_distance_m' => 20,
            'check_out_distance_m' => 25,
            'radius_snapshot_m' => 100,
            'status' => AttendanceStatus::PRESENT,
            'approval_status' => ApprovalStatus::AUTO,
            'approved_by' => null,
            'approved_at' => null,
            'note' => null,
            'is_suspect_gps' => false,
        ];
    }

    public function present(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AttendanceStatus::PRESENT,
            'approval_status' => ApprovalStatus::AUTO,
        ]);
    }

    public function late(): static
    {
        return $this->state(function (array $attributes) {
            $date = is_string($attributes['date'] ?? null) ? $attributes['date'] : now()->toDateString();

            return [
                'check_in_at' => "{$date} 08:25:00",
                'status' => AttendanceStatus::LATE,
                'approval_status' => ApprovalStatus::AUTO,
            ];
        });
    }

    public function outsideRadius(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_distance_m' => 240,
            'radius_snapshot_m' => 100,
            'status' => AttendanceStatus::OUTSIDERADIUS,
            'approval_status' => ApprovalStatus::PENDING,
            'note' => 'Tugas lapangan di luar kantor utama.',
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'approval_status' => ApprovalStatus::APPROVED,
            'approved_by' => User::factory()->supervisor(),
            'approved_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'approval_status' => ApprovalStatus::REJECTED,
            'approved_by' => User::factory()->supervisor(),
            'approved_at' => now(),
        ]);
    }

    public function absent(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_at' => null,
            'check_out_at' => null,
            'check_in_photo' => null,
            'check_out_photo' => null,
            'check_in_latitude' => null,
            'check_in_longitude' => null,
            'check_out_latitude' => null,
            'check_out_longitude' => null,
            'check_in_distance_m' => null,
            'check_out_distance_m' => null,
            'status' => AttendanceStatus::ABSENT,
            'approval_status' => ApprovalStatus::AUTO,
        ]);
    }
}
