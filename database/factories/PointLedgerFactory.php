<?php

namespace Database\Factories;

use App\Enums\LedgerType;
use App\Models\PointLedger;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PointLedger>
 */
class PointLedgerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->numberBetween(50, 5000);

        return [
            'user_id' => User::factory(),
            'deposit_id' => null,
            'redemption_id' => null,
            'type' => LedgerType::Credit,
            'amount' => $amount,
            'balance_after' => $amount,
            'description' => 'Poin dari setoran sampah',
        ];
    }
}
