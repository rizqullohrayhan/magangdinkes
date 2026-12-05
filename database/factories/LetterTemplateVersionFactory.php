<?php

namespace Database\Factories;

use App\Models\LetterTemplateVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LetterTemplateVersion> */
class LetterTemplateVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'path' => 'acceptance-letters/templates/'.fake()->uuid().'.docx',
            'original_name' => 'Template Surat.docx',
            'unknown_placeholders' => [],
        ];
    }
}
