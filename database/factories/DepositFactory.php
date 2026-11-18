<?php

namespace Database\Factories;

use App\Enums\DepositMethod;
use App\Enums\DepositStatus;
use App\Models\Deposit;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deposit>
 */
class DepositFactory extends Factory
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
            'partner_id' => Partner::factory(),
            'method' => DepositMethod::Dropoff,
            'scheduled_at' => fake()->dateTimeBetween('+1 day', '+2 weeks'),
            'status' => DepositStatus::Submitted,
            'total_estimated_weight' => fake()->randomFloat(2, 1, 30),
            'total_actual_weight' => null,
            'total_points' => 0,
            'rejection_reason' => null,
            'cancelled_at' => null,
        ];
    }

    public function pickup(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => DepositMethod::Pickup,
        ]);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DepositStatus::Confirmed,
        ]);
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DepositStatus::Verified,
            'verified_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DepositStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }
}
