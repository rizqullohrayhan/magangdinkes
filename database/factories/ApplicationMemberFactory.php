<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Models\Application;
use App\Models\ApplicationMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for an applicant's identity and member decision within an application.
 *
 * @extends Factory<ApplicationMember>
 */
class ApplicationMemberFactory extends Factory
{
    /** Return the default attributes for an applicant's identity and member decision within an application. */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'student_number' => fake()->unique()->numerify('2026########'),
            'phone' => fake()->numerify('08##########'),
            'major' => 'Kesehatan Masyarakat',
            'education_level' => EducationLevel::BACHELOR,
            'is_leader' => false,
            'status' => ApplicationStatus::SUBMITTED,
        ];
    }
}
