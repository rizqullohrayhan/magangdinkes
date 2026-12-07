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
 * Builds fixtures for an internship application with applicant details and a requested period.
 *
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /** Return the default attributes for an internship application with applicant details and a requested period. */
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

    /** Set submitted status with the fixture's submission fields. */
    public function submitted(): static
    {
        return $this->state(/** Set submitted status with the fixture's submission fields. */ fn (array $attributes) => [
            'status' => ApplicationStatus::SUBMITTED,
            'rejection_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);
    }

    /** Set accepted status and application verification fields. */
    public function accepted(): static
    {
        return $this->state(/** Set accepted status and application verification fields. */ fn (array $attributes) => [
            'status' => ApplicationStatus::ACCEPTED,
            'rejection_reason' => null,
            'verified_by' => User::factory()->hrAdmin(),
            'verified_at' => now(),
        ]);
    }

    /** Set rejected status and supporting decision fields. */
    public function rejected(): static
    {
        return $this->state(/** Set rejected status and supporting decision fields. */ fn (array $attributes) => [
            'status' => ApplicationStatus::REJECTED,
            'rejection_reason' => 'Kuota sub-bidang pada periode tersebut sudah penuh.',
            'verified_by' => User::factory()->hrAdmin(),
            'verified_at' => now(),
        ]);
    }
}
