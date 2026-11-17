<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    /**
     * Seed the demo accounts used during development.
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'Admin RecycleMate', 'email' => 'pele@test', 'phone' => '081200000001', 'role' => UserRole::Admin],
            ['name' => 'Warga Demo', 'email' => 'warga@recyclemate.test', 'phone' => '081200000002', 'role' => UserRole::User],
            ['name' => 'Mitra Demo', 'email' => 'mitra@recyclemate.test', 'phone' => '081200000003', 'role' => UserRole::Partner],
        ];

        foreach ($accounts as $account) {
            /** @var User $user */
            $user = User::query()->firstOrNew(['email' => $account['email']]);

            $user->forceFill([
                'name' => $account['name'],
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'phone' => $user->phone ?? $account['phone'],
                'address' => $user->address ?? 'Jl. Contoh No. 1, Jakarta',
                'role' => $account['role'],
                'point_balance' => $user->point_balance ?? 0,
            ])->save();
        }
    }
}
