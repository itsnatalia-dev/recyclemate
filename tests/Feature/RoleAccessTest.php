<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/partner')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_residents_can_access_their_dashboard_only(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/partner')->assertForbidden();
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_partners_can_access_the_partner_area_only(): void
    {
        $partner = User::factory()->partner()->create();

        $this->actingAs($partner)->get('/partner')->assertOk();
        $this->actingAs($partner)->get('/dashboard')->assertForbidden();
        $this->actingAs($partner)->get('/admin')->assertForbidden();
    }

    public function test_admins_can_access_the_admin_area_only(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/partner')->assertForbidden();
    }

    public function test_users_are_redirected_to_their_home_area_after_login(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->post('/logout');

        $partner = User::factory()->partner()->create();

        $this->post('/login', [
            'email' => $partner->email,
            'password' => 'password',
        ])->assertRedirect(route('partner.dashboard', absolute: false));
    }
}
