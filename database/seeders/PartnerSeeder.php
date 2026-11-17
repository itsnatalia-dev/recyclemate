<?php

namespace Database\Seeders;

use App\Models\Partner;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Database\Seeder;

class PartnerSeeder extends Seeder
{
    /**
     * Seed a demo partner that accepts every redeemable category.
     */
    public function run(): void
    {
        $partnerUser = User::query()->where('email', 'mitra@recyclemate.test')->firstOrFail();

        $partner = Partner::query()->updateOrCreate(
            ['user_id' => $partnerUser->id],
            [
                'location_name' => 'Bank Sampah RecycleMate',
                'address' => 'Jl. Hijau No. 10, Jakarta Selatan',
                'latitude' => -6.2615,
                'longitude' => 106.8106,
                'operating_hours' => [
                    'monday' => '08:00-16:00',
                    'tuesday' => '08:00-16:00',
                    'wednesday' => '08:00-16:00',
                    'thursday' => '08:00-16:00',
                    'friday' => '08:00-16:00',
                    'saturday' => '08:00-12:00',
                ],
                'is_active' => true,
            ],
        );

        $categoryIds = WasteCategory::query()
            ->where('points_per_kg', '>', 0)
            ->pluck('id')
            ->all();

        $partner->wasteCategories()->sync($categoryIds);
    }
}
