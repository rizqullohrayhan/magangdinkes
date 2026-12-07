<?php

namespace Database\Factories;

use App\Enums\LetterStatus;
use App\Models\AcceptanceLetter;
use App\Models\Application;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a draft letter attached to an accepted application.
 *
 * @extends Factory<AcceptanceLetter>
 */
class AcceptanceLetterFactory extends Factory
{
    /** Return the default attributes for a draft letter attached to an accepted application. */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory()->accepted(),
            'status' => LetterStatus::DRAFT,
            'draft_path' => 'acceptance-letters/drafts/'.fake()->uuid().'.docx',
            'generated_at' => now(),
        ];
    }

    /** Set issued status with a final artifact and issue metadata. */
    public function issued(): static
    {
        return $this->state(/** Set issued status with a final artifact and issue metadata. */ fn () => [
            'status' => LetterStatus::ISSUED,
            'number' => fake()->unique()->numerify('400.7/#####/102.1/2026'),
            'letter_date' => today(),
            'final_path' => 'acceptance-letters/final/'.fake()->uuid().'.pdf',
            'issued_at' => now(),
        ]);
    }
}
