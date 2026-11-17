<?php

namespace Database\Factories;

use App\Models\Deposit;
use App\Models\DepositItem;
use App\Models\WasteCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepositItem>
 */
class DepositItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $pointsPerKg = fake()->randomElement([40, 50, 60, 100, 150]);

        return [
            'deposit_id' => Deposit::factory(),
            'waste_category_id' => WasteCategory::factory(),
            'estimated_weight' => fake()->randomFloat(2, 0.5, 20),
            'actual_weight' => null,
            'points_per_kg' => $pointsPerKg,
            'points' => 0,
        ];
    }
}
