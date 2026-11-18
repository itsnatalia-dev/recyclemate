<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\User;
use App\Models\WasteCategory;
use Database\Seeders\WasteCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(WasteCategorySeeder::class);
    }

    public function test_resident_dashboard_renders_for_a_resident(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Saldo poin')
            ->assertSee('Plastik');
    }

    public function test_partner_dashboard_renders_with_location_details(): void
    {
        $partnerUser = User::factory()->partner()->create();

        $partner = Partner::factory()->create([
            'user_id' => $partnerUser->id,
            'location_name' => 'Bank Sampah RecycleMate',
        ]);

        $partner->wasteCategories()->attach(WasteCategory::query()->limit(2)->pluck('id'));

        $this->actingAs($partnerUser)
            ->get('/partner')
            ->assertOk()
            ->assertSee('Bank Sampah RecycleMate')
            ->assertSee('Kategori diterima');
    }

    public function test_admin_dashboard_renders_platform_statistics(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Warga terdaftar')
            ->assertSee('Poin diberikan');
    }

    public function test_profile_page_renders_for_every_role(): void
    {
        $users = [
            User::factory()->admin()->create(),
            User::factory()->partner()->create(),
            User::factory()->create(),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)
                ->get('/profile')
                ->assertOk()
                ->assertSee('Profil & Keamanan');
        }
    }
}
