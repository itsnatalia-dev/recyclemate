<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Deposit;
use App\Models\Partner;
use App\Models\PointLedger;
use App\Models\User;
use App\Models\WasteCategory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_seeds_a_working_foundation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, WasteCategory::query()->count());
        $this->assertSame(6, WasteCategory::query()->where('points_per_kg', '>', 0)->count());

        $admin = User::query()->where('email', 'pele@test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);

        $partnerUser = User::query()->where('email', 'mitra@recyclemate.test')->firstOrFail();
        $this->assertSame(UserRole::Partner, $partnerUser->role);

        $partner = Partner::query()->where('user_id', $partnerUser->id)->firstOrFail();
        $this->assertTrue($partner->is_active);
        $this->assertCount(6, $partner->wasteCategories);
    }

    public function test_the_seed_data_includes_ten_dummy_deposits_for_the_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $dummyIds = User::query()
            ->where('email', 'like', 'dummy%@recyclemate.test')
            ->pluck('id');

        $this->assertCount(10, $dummyIds);

        $deposits = Deposit::query()->whereIn('user_id', $dummyIds)->get();

        $this->assertCount(10, $deposits);
        $this->assertTrue($deposits->every(
            fn (Deposit $deposit): bool => $deposit->verified_at !== null,
        ));

        $durations = $deposits
            ->map(fn (Deposit $deposit): float => round(
                $deposit->created_at->diffInMinutes($deposit->verified_at, true) / 60,
                2,
            ))
            ->sort()
            ->values();

        $this->assertSame(
            [3.0, 5.0, 8.0, 10.0, 12.0, 16.0, 20.0, 24.0, 30.0, 78.0],
            $durations->all(),
        );
        $this->assertSame(10, PointLedger::query()->whereIn('user_id', $dummyIds)->count());
    }
}
