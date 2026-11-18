<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * The waste category catalog is always seeded because the application
     * needs it to run. Demo accounts, sample partners, sample rewards, and
     * dummy deposits are development data and are skipped in production.
     */
    public function run(): void
    {
        $this->call(WasteCategorySeeder::class);

        if (app()->environment('production')) {
            $this->command?->warn('APP_ENV=production: akun demo dan data contoh tidak di-seed.');

            return;
        }

        $this->call([
            DemoUserSeeder::class,
            PartnerSeeder::class,
            RewardSeeder::class,
            DemoDepositSeeder::class,
            DummyDepositSeeder::class,
        ]);
    }
}
