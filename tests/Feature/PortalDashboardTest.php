<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_resident_dashboard_renders_for_a_seeded_resident(): void
    {
        $user = User::query()->where('email', 'warga@recyclemate.test')->firstOrFail();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Saldo poin')
            ->assertSee('Plastik');
    }

    public function test_partner_dashboard_renders_with_location_details(): void
    {
        $partner = User::query()->where('email', 'mitra@recyclemate.test')->firstOrFail();

        $this->actingAs($partner)
            ->get('/partner')
            ->assertOk()
            ->assertSee('Bank Sampah RecycleMate')
            ->assertSee('Kategori diterima');
    }

    public function test_admin_dashboard_renders_platform_statistics(): void
    {
        $admin = User::query()->where('email', 'pele@test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Warga terdaftar')
            ->assertSee('Poin diberikan');
    }

    public function test_profile_page_renders_for_every_role(): void
    {
        foreach (['pele@test', 'mitra@recyclemate.test', 'warga@recyclemate.test'] as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get('/profile')
                ->assertOk()
                ->assertSee('Profil & Keamanan');
        }
    }
}
