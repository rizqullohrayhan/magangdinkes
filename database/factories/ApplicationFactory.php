<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Models\Application;
use App\Models\Institution;
use App\Models\Subdivision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'intern_id' => null,
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'student_number' => fake()->numerify('2023########'),
            'major' => fake()->randomElement(['Kesehatan Masyarakat', 'Teknik Informatika', 'Sistem Informasi', 'Gizi']),
            'education_level' => EducationLevel::BACHELOR,
            'address' => fake()->address(),
            'institution_name' => 'Universitas Airlangga',
            'institution_id' => Institution::factory(),
            'preferred_division_id' => null,
            'preferred_subdivision_id' => Subdivision::factory(),
            'requested_start_date' => now()->toDateString(),
            'requested_end_date' => now()->addMonths(2)->toDateString(),
            'cover_letter_number' => fake()->numerify('MAG/####'),
            'cover_letter_date' => now()->toDateString(),
            'cover_letter_signer_position' => 'Ketua Program Studi',
            'cover_letter_place' => 'Surabaya',
            'cover_letter_path' => 'applications/surat-pengantar-contoh.pdf',
            'status' => ApplicationStatus::SUBMITTED,
            'rejection_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApplicationStatus::SUBMITTED,
            'rejection_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApplicationStatus::ACCEPTED,
            'rejection_reason' => null,
            'verified_by' => User::factory()->hrAdmin(),
            'verified_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ApplicationStatus::REJECTED,
            'rejection_reason' => 'Kuota sub-bidang pada periode tersebut sudah penuh.',
            'verified_by' => User::factory()->hrAdmin(),
            'verified_at' => now(),
        ]);
    }
}
