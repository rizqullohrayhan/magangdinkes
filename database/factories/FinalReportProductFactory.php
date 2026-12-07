<?php

namespace Database\Factories;

use App\Enums\FinalReportProductType;
use App\Models\FinalReportProduct;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a file or link deliverable attached to a placement.
 *
 * @extends Factory<FinalReportProduct>
 */
class FinalReportProductFactory extends Factory
{
    /** Return the default attributes for a file or link deliverable attached to a placement. */
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'title' => fake()->words(3, true),
            'type' => FinalReportProductType::LINK,
            'url' => 'https://example.test/hasil-produk',
            'sort_order' => 1,
        ];
    }
}
