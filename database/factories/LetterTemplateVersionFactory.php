<?php

namespace Database\Factories;

use App\Models\LetterTemplateVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for acceptance letter template version metadata.
 *
 * @extends Factory<LetterTemplateVersion>
 */
class LetterTemplateVersionFactory extends Factory
{
    /** Return the default attributes for acceptance letter template version metadata. */
    public function definition(): array
    {
        return [
            'path' => 'acceptance-letters/templates/'.fake()->uuid().'.docx',
            'original_name' => 'Template Surat.docx',
            'unknown_placeholders' => [],
        ];
    }
}
