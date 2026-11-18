<?php

namespace Database\Seeders;

use App\Enums\DepositMethod;
use App\Enums\DepositStatus;
use App\Enums\LedgerType;
use App\Models\Deposit;
use App\Models\DepositItem;
use App\Models\Partner;
use App\Models\PointLedger;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Database\Seeder;

class DemoDepositSeeder extends Seeder
{
    /**
     * Seed one completed deposit so the demo resident has impact data and points to redeem.
     */
    public function run(): void
    {
        $resident = User::query()->where('email', 'warga@recyclemate.test')->firstOrFail();

        if ($resident->deposits()
            ->whereIn('status', [DepositStatus::Verified, DepositStatus::Completed])
            ->exists()) {
            return;
        }

        $partner = Partner::query()->where('is_active', true)->firstOrFail();
        $plastic = WasteCategory::query()->where('slug', 'plastik')->firstOrFail();
        $paper = WasteCategory::query()->where('slug', 'kertas')->firstOrFail();

        $items = [
            ['category' => $plastic, 'weight' => 4.00, 'points_per_kg' => $plastic->points_per_kg],
            ['category' => $paper, 'weight' => 2.00, 'points_per_kg' => $paper->points_per_kg],
        ];

        $totalWeight = array_sum(array_column($items, 'weight'));
        $totalPoints = array_sum(array_map(
            fn (array $item): int => (int) round($item['weight'] * $item['points_per_kg']),
            $items,
        ));

        $deposit = Deposit::query()->create([
            'user_id' => $resident->id,
            'partner_id' => $partner->id,
            'method' => DepositMethod::Dropoff,
            'scheduled_at' => now()->subDays(3),
            'status' => DepositStatus::Completed,
            'total_estimated_weight' => $totalWeight,
            'total_actual_weight' => $totalWeight,
            'total_points' => $totalPoints,
            'verified_at' => now()->subDays(2),
        ]);

        $deposit->forceFill([
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subDays(2),
        ])->save(['timestamps' => false]);

        foreach ($items as $item) {
            DepositItem::query()->create([
                'deposit_id' => $deposit->id,
                'waste_category_id' => $item['category']->id,
                'estimated_weight' => $item['weight'],
                'actual_weight' => $item['weight'],
                'points_per_kg' => $item['points_per_kg'],
                'points' => (int) round($item['weight'] * $item['points_per_kg']),
            ]);
        }

        PointLedger::query()->create([
            'user_id' => $resident->id,
            'deposit_id' => $deposit->id,
            'type' => LedgerType::Credit,
            'amount' => $totalPoints,
            'balance_after' => $totalPoints,
            'description' => 'Poin dari setoran #'.$deposit->id,
        ]);

        $resident->forceFill(['point_balance' => $totalPoints])->save();
    }
}
