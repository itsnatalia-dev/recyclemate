<?php

namespace Database\Factories;

use App\Models\Reward;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reward>
 */
class RewardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Voucher '.fake()->word(),
            'description' => fake()->sentence(),
            'points_cost' => fake()->randomElement([500, 1000, 2500, 5000]),
            'stock' => fake()->numberBetween(5, 100),
            'is_active' => true,
        ];
    }
}
