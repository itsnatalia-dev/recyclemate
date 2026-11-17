<?php

namespace Database\Factories;

use App\Models\Partner;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->partner(),
            'location_name' => 'Bank Sampah '.fake()->city(),
            'address' => fake()->address(),
            'latitude' => fake()->latitude(-8.5, -6.0),
            'longitude' => fake()->longitude(106.5, 107.5),
            'operating_hours' => [
                'monday' => '08:00-16:00',
                'tuesday' => '08:00-16:00',
                'wednesday' => '08:00-16:00',
                'thursday' => '08:00-16:00',
                'friday' => '08:00-16:00',
                'saturday' => '08:00-12:00',
            ],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
