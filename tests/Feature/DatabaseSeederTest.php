<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Partner;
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
}
