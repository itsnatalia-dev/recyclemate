<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\Partner;
use App\Models\Reward;
use App\Models\User;
use App\Models\WasteCategory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_seeds_the_waste_category_catalog(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, WasteCategory::query()->count());
        $this->assertSame(6, WasteCategory::query()->where('points_per_kg', '>', 0)->count());
    }

    public function test_the_application_does_not_seed_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Partner::query()->count());
        $this->assertSame(0, Reward::query()->count());
        $this->assertSame(0, Deposit::query()->count());
    }
}
