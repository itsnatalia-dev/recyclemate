<?php

namespace Tests\Feature;

use App\Enums\DepositStatus;
use App\Enums\RedemptionStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Deposit;
use App\Models\Partner;
use App\Models\Redemption;
use App\Models\Reward;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WasteItem;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function category(string $name = 'Plastik', string $slug = 'plastik', int $points = 100): WasteCategory
    {
        return WasteCategory::factory()->create([
            'name' => $name,
            'slug' => $slug,
            'points_per_kg' => $points,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function categoryPayload(array $overrides = []): array
    {
        return [
            'name' => 'Logam',
            'slug' => '',
            'description' => 'Kaleng dan logam ringan.',
            'examples' => 'Kaleng minuman, tutup botol logam.',
            'sorting_guide' => 'Bersihkan sisa isi.',
            'cleaning_guide' => 'Bilas dan keringkan.',
            'points_per_kg' => 150,
            'icon' => 'can',
            'color' => '#f59e0b',
            'is_recyclable' => '1',
            'is_active' => '1',
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function partnerPayload(User $user, array $categoryIds, array $overrides = []): array
    {
        return [
            'user_id' => $user->id,
            'location_name' => 'Bank Sampah Hijau',
            'address' => 'Jl. Hijau No. 1, Bandung',
            'latitude' => -6.9147,
            'longitude' => 107.6098,
            'operating_hours' => ['monday' => '08:00-16:00', 'sunday' => ''],
            'category_ids' => $categoryIds,
            'is_active' => '1',
            ...$overrides,
        ];
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.categories.index'))->assertRedirect('/login');
        $this->get(route('admin.partners.index'))->assertRedirect('/login');
        $this->get(route('admin.users.index'))->assertRedirect('/login');
        $this->get(route('admin.rewards.index'))->assertRedirect('/login');
        $this->get(route('admin.activity.index'))->assertRedirect('/login');
    }

    public function test_only_admins_can_access_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.categories.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->partner()->create())
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.users.store'), [])
            ->assertForbidden();
    }

    public function test_admin_dashboard_links_to_every_management_section(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.categories.index'), false)
            ->assertSee(route('admin.partners.index'), false)
            ->assertSee(route('admin.users.index'), false)
            ->assertSee(route('admin.rewards.index'), false)
            ->assertSee(route('admin.activity.index'), false)
            ->assertSee('Belum ada data perbandingan')
            ->assertSee('Belum ada setoran terverifikasi')
            ->assertDontSee('fase berikutnya');
    }

    public function test_admin_dashboard_compares_estimated_and_actual_weight(): void
    {
        $resident = User::factory()->create(['name' => 'Warga Timbang']);

        Deposit::factory()->verified()->create([
            'user_id' => $resident->id,
            'total_estimated_weight' => 10,
            'total_actual_weight' => 9,
        ]);

        Deposit::factory()->create([
            'user_id' => $resident->id,
            'status' => DepositStatus::Completed,
            'total_estimated_weight' => 5,
            'total_actual_weight' => 5,
        ]);

        Deposit::factory()->create([
            'user_id' => $resident->id,
            'status' => DepositStatus::Submitted,
            'total_estimated_weight' => 100,
            'total_actual_weight' => null,
        ]);

        $response = $this->actingAs($this->admin())->get(route('admin.dashboard'));

        $response
            ->assertOk()
            ->assertSee('Estimasi vs berat aktual')
            ->assertSee('Warga Timbang')
            ->assertSee('15,00')
            ->assertSee('14,00')
            ->assertSee('-1,00')
            ->assertSee('93,3%')
            ->assertSee('Setoran #');

        $response->assertViewHas('totalEstimatedWeight', 15.0);
        $response->assertViewHas('totalActualWeight', 14.0);
        $response->assertViewHas('weightVariance', -1.0);
        $response->assertViewHas('weightAccuracy', 93.3);
        $response->assertViewHas('chartMaxWeight', 10.0);

        $comparison = $response->viewData('weightComparison');

        $this->assertCount(2, $comparison);
        $this->assertFalse($comparison->contains(
            fn (Deposit $deposit): bool => (float) $deposit->total_estimated_weight === 100.0,
        ));
    }

    public function test_admin_dashboard_shows_duration_box_plot_for_the_last_week(): void
    {
        $resident = User::factory()->create();
        $verifiedAt = now()->subDay();

        foreach ([4, 8, 12, 30] as $hours) {
            $this->depositVerifiedHoursAgo($resident, (float) $hours, $verifiedAt);
        }

        // Verified more than a week ago and unfinished deposits are ignored.
        $this->depositVerifiedHoursAgo($resident, 2, now()->subDays(8));

        Deposit::factory()->create([
            'user_id' => $resident->id,
            'status' => DepositStatus::Submitted,
            'verified_at' => null,
        ]);

        $response = $this->actingAs($this->admin())->get(route('admin.dashboard'));

        $response
            ->assertOk()
            ->assertSee('Durasi penyelesaian setoran')
            ->assertSee('Median durasi')
            ->assertSee('10,0 jam')
            ->assertDontSee('Belum ada setoran terverifikasi');

        $stats = $response->viewData('durationStats');

        $this->assertSame(4, $stats['count']);
        $this->assertSame(4.0, $stats['min']);
        $this->assertSame(7.0, $stats['q1']);
        $this->assertSame(10.0, $stats['median']);
        $this->assertSame(16.5, $stats['q3']);
        $this->assertSame(4.0, $stats['whiskerLow']);
        $this->assertSame(30.0, $stats['whiskerHigh']);
        $this->assertSame([], $stats['outliers']);
        $this->assertSame(12.0, (float) $response->viewData('durationAxisStep'));
        $this->assertSame(48.0, (float) $response->viewData('durationAxisMax'));
    }

    public function test_duration_box_plot_flags_outliers_outside_the_whiskers(): void
    {
        $resident = User::factory()->create();
        $verifiedAt = now()->subDay();

        foreach ([2, 4, 6, 72] as $hours) {
            $this->depositVerifiedHoursAgo($resident, (float) $hours, $verifiedAt);
        }

        $response = $this->actingAs($this->admin())->get(route('admin.dashboard'));

        $response
            ->assertOk()
            ->assertSee('Outlier')
            ->assertSee('Outlier: 72,0 jam');

        $stats = $response->viewData('durationStats');

        $this->assertSame(6.0, $stats['whiskerHigh']);
        $this->assertSame([72.0], $stats['outliers']);
        $this->assertSame(24.0, (float) $response->viewData('durationAxisStep'));
        $this->assertSame(96.0, (float) $response->viewData('durationAxisMax'));
    }

    /**
     * Create a verified deposit whose verification happened at a fixed time.
     */
    private function depositVerifiedHoursAgo(User $resident, float $hours, Carbon $verifiedAt): Deposit
    {
        $deposit = Deposit::factory()->verified()->create([
            'user_id' => $resident->id,
        ]);

        $deposit->forceFill([
            'created_at' => $verifiedAt->copy()->subMinutes((int) round($hours * 60)),
            'verified_at' => $verifiedAt,
        ])->save(['timestamps' => false]);

        return $deposit->refresh();
    }

    public function test_admin_can_create_a_category_with_an_automatic_slug(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), $this->categoryPayload())
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasNoErrors();

        $category = WasteCategory::query()->where('name', 'Logam')->firstOrFail();

        $this->assertSame('logam', $category->slug);
        $this->assertSame(150, $category->points_per_kg);
        $this->assertTrue($category->is_active);
        $this->assertTrue($category->is_recyclable);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'category.created',
            'subject_id' => $category->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_category_creation_validates_unique_name_and_points(): void
    {
        $this->category();

        $this->actingAs($this->admin())
            ->post(route('admin.categories.store'), $this->categoryPayload([
                'name' => 'Plastik',
                'points_per_kg' => -5,
            ]))
            ->assertSessionHasErrors(['name', 'points_per_kg']);

        $this->assertDatabaseCount('waste_categories', 1);
    }

    public function test_admin_can_update_a_category_without_changing_its_slug(): void
    {
        $category = $this->category();

        $this->actingAs($this->admin())
            ->put(route('admin.categories.update', $category), $this->categoryPayload([
                'name' => 'Plastik Baru',
                'slug' => '',
                'points_per_kg' => 175,
                'is_active' => '0',
            ]))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasNoErrors();

        $category->refresh();

        $this->assertSame('Plastik Baru', $category->name);
        $this->assertSame('plastik', $category->slug);
        $this->assertSame(175, $category->points_per_kg);
        $this->assertFalse($category->is_active);
    }

    public function test_category_used_by_waste_items_cannot_be_deleted(): void
    {
        $category = $this->category();
        WasteItem::factory()->for($category, 'category')->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('waste_categories', ['id' => $category->id]);
    }

    public function test_category_used_by_deposit_items_cannot_be_deleted(): void
    {
        $category = $this->category();
        $partner = Partner::factory()->create();
        $deposit = Deposit::factory()->create([
            'partner_id' => $partner->id,
            'status' => DepositStatus::Submitted,
        ]);

        $deposit->items()->create([
            'waste_category_id' => $category->id,
            'estimated_weight' => 1.5,
            'points_per_kg' => 100,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('waste_categories', ['id' => $category->id]);
    }

    public function test_unused_category_can_be_deleted_and_detached_from_partners(): void
    {
        $category = $this->category();
        $partner = Partner::factory()->create();
        $partner->wasteCategories()->attach($category);

        $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('waste_categories', ['id' => $category->id]);
        $this->assertDatabaseCount('partner_waste_category', 0);
    }

    public function test_admin_can_create_an_account_with_a_role(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), [
                'name' => 'Mitra Baru',
                'email' => 'mitra.baru@example.test',
                'phone' => '081200000099',
                'address' => 'Jl. Baru No. 2',
                'role' => UserRole::Partner->value,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'mitra.baru@example.test')->firstOrFail();

        $this->assertSame(UserRole::Partner, $user->role);
        $this->assertSame(0, $user->point_balance);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_account_creation_rejects_duplicate_email_and_short_password(): void
    {
        User::factory()->create(['email' => 'ada@example.test']);

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), [
                'name' => 'Duplikat',
                'email' => 'ada@example.test',
                'role' => UserRole::User->value,
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_admin_can_change_another_users_role(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $user), ['role' => UserRole::Admin->value])
            ->assertSessionHas('status');

        $this->assertSame(UserRole::Admin, $user->refresh()->role);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'user.role_changed',
            'subject_id' => $user->id,
        ]);
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $admin), ['role' => UserRole::User->value])
            ->assertSessionHas('error');

        $this->assertSame(UserRole::Admin, $admin->refresh()->role);
    }

    public function test_demoting_a_partner_account_deactivates_its_location(): void
    {
        $partnerUser = User::factory()->partner()->create();
        $partner = Partner::factory()->create(['user_id' => $partnerUser->id]);

        $this->actingAs($this->admin())
            ->patch(route('admin.users.role', $partnerUser), ['role' => UserRole::User->value])
            ->assertSessionHas('status');

        $this->assertSame(UserRole::User, $partnerUser->refresh()->role);
        $this->assertFalse($partner->refresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'partner.deactivated']);
    }

    public function test_admin_can_register_a_partner_location(): void
    {
        $admin = $this->admin();
        $partnerUser = User::factory()->partner()->create();
        $plastic = $this->category();
        $paper = $this->category('Kertas', 'kertas', 60);

        $this->actingAs($admin)
            ->post(route('admin.partners.store'), $this->partnerPayload($partnerUser, [$plastic->id, $paper->id]))
            ->assertRedirect(route('admin.partners.index'))
            ->assertSessionHasNoErrors();

        $partner = Partner::query()->where('user_id', $partnerUser->id)->firstOrFail();

        $this->assertSame('Bank Sampah Hijau', $partner->location_name);
        $this->assertSame(['monday' => '08:00-16:00'], $partner->operating_hours);
        $this->assertTrue($partner->is_active);
        $this->assertEqualsCanonicalizing(
            [$plastic->id, $paper->id],
            $partner->wasteCategories()->pluck('waste_categories.id')->all(),
        );
    }

    public function test_partner_registration_requires_a_free_partner_account(): void
    {
        $admin = $this->admin();
        $resident = User::factory()->create();
        $linkedPartnerUser = User::factory()->partner()->create();
        Partner::factory()->create(['user_id' => $linkedPartnerUser->id]);
        $category = $this->category();

        $this->actingAs($admin)
            ->post(route('admin.partners.store'), $this->partnerPayload($resident, [$category->id]))
            ->assertSessionHasErrors('user_id');

        $this->actingAs($admin)
            ->post(route('admin.partners.store'), $this->partnerPayload($linkedPartnerUser, [$category->id]))
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('partners', 1);
    }

    public function test_admin_can_update_a_partner_and_sync_categories(): void
    {
        $partner = Partner::factory()->create();
        $plastic = $this->category();
        $glass = $this->category('Kaca', 'kaca', 80);
        $partner->wasteCategories()->sync([$plastic->id]);

        $this->actingAs($this->admin())
            ->put(route('admin.partners.update', $partner), [
                'location_name' => 'Bank Sampah Baru',
                'address' => 'Jl. Baru No. 5',
                'latitude' => -7.0,
                'longitude' => 110.0,
                'operating_hours' => ['monday' => '09:00-17:00'],
                'category_ids' => [$glass->id],
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.partners.index'))
            ->assertSessionHasNoErrors();

        $partner->refresh();

        $this->assertSame('Bank Sampah Baru', $partner->location_name);
        $this->assertFalse($partner->is_active);
        $this->assertSame(['monday' => '09:00-17:00'], $partner->operating_hours);
        $this->assertSame([$glass->id], $partner->wasteCategories()->pluck('waste_categories.id')->all());
    }

    public function test_partner_with_deposits_cannot_be_deleted(): void
    {
        $partner = Partner::factory()->create();
        Deposit::factory()->create(['partner_id' => $partner->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.partners.destroy', $partner))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('partners', ['id' => $partner->id]);
    }

    public function test_partner_without_deposits_can_be_deleted(): void
    {
        $partner = Partner::factory()->create();
        $partner->wasteCategories()->attach($this->category());

        $this->actingAs($this->admin())
            ->delete(route('admin.partners.destroy', $partner))
            ->assertRedirect(route('admin.partners.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('partners', ['id' => $partner->id]);
        $this->assertDatabaseCount('partner_waste_category', 0);
    }

    public function test_admin_can_create_and_update_a_reward(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.rewards.store'), [
                'name' => 'Voucher Kopi',
                'description' => 'Voucher kopi gratis.',
                'points_cost' => 1200,
                'stock' => 25,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.rewards.index'))
            ->assertSessionHasNoErrors();

        $reward = Reward::query()->where('name', 'Voucher Kopi')->firstOrFail();

        $this->actingAs($this->admin())
            ->put(route('admin.rewards.update', $reward), [
                'name' => 'Voucher Kopi',
                'description' => 'Voucher kopi gratis.',
                'points_cost' => 1500,
                'stock' => 0,
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.rewards.index'))
            ->assertSessionHasNoErrors();

        $reward->refresh();

        $this->assertSame(1500, $reward->points_cost);
        $this->assertSame(0, $reward->stock);
        $this->assertFalse($reward->is_active);
    }

    public function test_reward_with_redemptions_cannot_be_deleted(): void
    {
        $reward = Reward::factory()->create();
        Redemption::factory()->create([
            'reward_id' => $reward->id,
            'status' => RedemptionStatus::Pending,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.rewards.destroy', $reward))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('rewards', ['id' => $reward->id]);
    }

    public function test_reward_without_redemptions_can_be_deleted(): void
    {
        $reward = Reward::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.rewards.destroy', $reward))
            ->assertRedirect(route('admin.rewards.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('rewards', ['id' => $reward->id]);
    }

    public function test_admin_management_pages_render_with_seeded_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'pele@test')->firstOrFail();
        $category = WasteCategory::query()->firstOrFail();
        $partner = Partner::query()->firstOrFail();
        $reward = Reward::query()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk()->assertSee('Daftar kategori');
        $this->actingAs($admin)->get(route('admin.categories.create'))->assertOk()->assertSee('Tambah kategori');
        $this->actingAs($admin)->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Edit kategori');

        $this->actingAs($admin)->get(route('admin.partners.index'))->assertOk()->assertSee('Daftar mitra');
        $this->actingAs($admin)->get(route('admin.partners.create'))->assertOk()->assertSee('Tambah mitra');
        $this->actingAs($admin)->get(route('admin.partners.edit', $partner))->assertOk()->assertSee('Edit mitra');

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Daftar akun');
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk()->assertSee('Buat akun');

        $this->actingAs($admin)->get(route('admin.rewards.index'))->assertOk()->assertSee('Katalog reward');
        $this->actingAs($admin)->get(route('admin.rewards.create'))->assertOk()->assertSee('Tambah reward');
        $this->actingAs($admin)->get(route('admin.rewards.edit', $reward))->assertOk()->assertSee('Edit reward');

        $this->actingAs($admin)->get(route('admin.activity.index'))->assertOk()->assertSee('Log aktivitas');
    }

    public function test_activity_log_lists_and_filters_entries(): void
    {
        $admin = $this->admin();
        $resident = User::factory()->create(['name' => 'Warga Log']);

        ActivityLog::record('deposit.verified', null, ['total_points' => 250], $resident);
        ActivityLog::record('category.created', null, ['name' => 'Logam'], $admin);

        $this->actingAs($admin)
            ->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee('Setoran diverifikasi')
            ->assertSee('Kategori dibuat')
            ->assertSee('Warga Log');

        $this->actingAs($admin)
            ->get(route('admin.activity.index', ['action' => 'deposit.verified']))
            ->assertOk()
            ->assertSee('badge-info">Setoran diverifikasi', false)
            ->assertDontSee('badge-info">Kategori dibuat', false);

        $this->actingAs($admin)
            ->get(route('admin.activity.index', ['user_id' => $admin->id]))
            ->assertOk()
            ->assertSee('badge-info">Kategori dibuat', false)
            ->assertDontSee('badge-info">Setoran diverifikasi', false);
    }
}
