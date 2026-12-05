<?php

namespace Database\Factories;

use App\Enums\FinalReportProductType;
use App\Models\FinalReportProduct;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FinalReportProduct> */
class FinalReportProductFactory extends Factory
{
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
