<?php

namespace Database\Seeders;

use App\Models\Reward;
use Illuminate\Database\Seeder;

class RewardSeeder extends Seeder
{
    /**
     * Seed the sample reward catalog.
     */
    public function run(): void
    {
        $rewards = [
            ['name' => 'Voucher Belanja Rp 25.000', 'points_cost' => 1000, 'stock' => 50],
            ['name' => 'Tote Bag RecycleMate', 'points_cost' => 2500, 'stock' => 30],
            ['name' => 'Donasi Bibit Pohon', 'points_cost' => 500, 'stock' => 100],
        ];

        foreach ($rewards as $reward) {
            Reward::query()->updateOrCreate(
                ['name' => $reward['name']],
                [...$reward, 'description' => 'Hadiah contoh untuk pengembangan.', 'is_active' => true],
            );
        }
    }
}
