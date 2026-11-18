<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_verified_admin_account(): void
    {
        $this->artisan('recyclemate:create-admin', [
            '--name' => 'Admin Baru',
            '--email' => 'Admin@Example.com',
            '--password' => 'rahasia-sekali',
        ])->assertSuccessful();

        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame('Admin Baru', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(0, $admin->point_balance);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('rahasia-sekali', $admin->password));
    }

    public function test_it_rejects_an_email_that_is_already_registered(): void
    {
        User::factory()->create(['email' => 'admin@example.com']);

        $this->artisan('recyclemate:create-admin', [
            '--name' => 'Admin Baru',
            '--email' => 'admin@example.com',
            '--password' => 'rahasia-sekali',
        ])->assertExitCode(1);

        $this->assertSame(1, User::query()->where('email', 'admin@example.com')->count());
    }
}
