<?php

namespace Database\Factories;

use App\Enums\WasteItemStatus;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WasteItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WasteItem>
 */
class WasteItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'waste_category_id' => WasteCategory::factory(),
            'estimated_weight' => fake()->randomFloat(2, 0.25, 25),
            'quantity' => fake()->numberBetween(1, 20),
            'notes' => fake()->optional()->sentence(),
            'photo_path' => null,
            'status' => WasteItemStatus::Draft,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WasteItemStatus::Submitted,
        ]);
    }
}
