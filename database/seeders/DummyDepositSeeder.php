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

class DummyDepositSeeder extends Seeder
{
    /**
     * Seed ten completed deposits so the dashboard charts show a realistic distribution.
     *
     * Verification times are spread across the last week and durations range
     * from a few hours to more than three days, including one outlier.
     */
    public function run(): void
    {
        if (User::query()->where('email', 'dummy01@recyclemate.test')->exists()) {
            return;
        }

        $partner = Partner::query()->where('is_active', true)->firstOrFail();

        $categories = WasteCategory::query()
            ->whereIn('slug', ['plastik', 'kertas', 'kardus', 'logam', 'kaca', 'elektronik'])
            ->get()
            ->keyBy('slug');

        $samples = [
            ['duration' => 3, 'weight' => 2.40, 'category' => 'plastik'],
            ['duration' => 5, 'weight' => 3.20, 'category' => 'kertas'],
            ['duration' => 8, 'weight' => 1.80, 'category' => 'kardus'],
            ['duration' => 10, 'weight' => 4.50, 'category' => 'logam'],
            ['duration' => 12, 'weight' => 2.10, 'category' => 'kaca'],
            ['duration' => 16, 'weight' => 5.00, 'category' => 'plastik'],
            ['duration' => 20, 'weight' => 3.60, 'category' => 'elektronik'],
            ['duration' => 24, 'weight' => 6.20, 'category' => 'kertas'],
            ['duration' => 30, 'weight' => 4.00, 'category' => 'kardus'],
            ['duration' => 78, 'weight' => 2.80, 'category' => 'logam'],
        ];

        foreach ($samples as $index => $sample) {
            $number = $index + 1;
            $verifiedAt = now()->subHours(6 + $index * 12);
            $createdAt = $verifiedAt->copy()->subHours($sample['duration']);

            /** @var WasteCategory $category */
            $category = $categories[$sample['category']];
            $points = (int) round($sample['weight'] * $category->points_per_kg);

            $user = User::factory()->create([
                'name' => 'Warga Dummy '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'email' => 'dummy'.str_pad((string) $number, 2, '0', STR_PAD_LEFT).'@recyclemate.test',
                'point_balance' => $points,
            ]);

            $deposit = Deposit::query()->create([
                'user_id' => $user->id,
                'partner_id' => $partner->id,
                'method' => DepositMethod::Dropoff,
                'scheduled_at' => $createdAt->copy()->addHours(2),
                'status' => DepositStatus::Completed,
                'total_estimated_weight' => $sample['weight'],
                'total_actual_weight' => $sample['weight'],
                'total_points' => $points,
                'verified_at' => $verifiedAt,
            ]);

            $deposit->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $verifiedAt,
            ])->save(['timestamps' => false]);

            DepositItem::query()->create([
                'deposit_id' => $deposit->id,
                'waste_category_id' => $category->id,
                'estimated_weight' => $sample['weight'],
                'actual_weight' => $sample['weight'],
                'points_per_kg' => $category->points_per_kg,
                'points' => $points,
            ]);

            PointLedger::query()->create([
                'user_id' => $user->id,
                'deposit_id' => $deposit->id,
                'type' => LedgerType::Credit,
                'amount' => $points,
                'balance_after' => $points,
                'description' => 'Poin dari setoran #'.$deposit->id,
            ]);
        }
    }
}
