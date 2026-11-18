<?php

namespace Tests\Feature;

use App\Enums\DepositStatus;
use App\Models\Deposit;
use App\Models\DepositItem;
use App\Models\Partner;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PartnerRecapTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $name, string $slug, int $pointsPerKg): WasteCategory
    {
        return WasteCategory::factory()->create([
            'name' => $name,
            'slug' => $slug,
            'points_per_kg' => $pointsPerKg,
        ]);
    }

    /**
     * Create a settled deposit with one item per provided category.
     *
     * @param  array<int, array{category: WasteCategory, weight: float, points: int}>  $items
     */
    private function settledDeposit(
        Partner $partner,
        array $items,
        ?Carbon $verifiedAt = null,
        DepositStatus $status = DepositStatus::Completed,
        ?User $resident = null,
    ): Deposit {
        $totalWeight = round(array_sum(array_column($items, 'weight')), 2);
        $totalPoints = array_sum(array_column($items, 'points'));

        $deposit = Deposit::factory()->create([
            'user_id' => ($resident ?? User::factory()->create())->id,
            'partner_id' => $partner->id,
            'status' => $status,
            'total_estimated_weight' => $totalWeight,
            'total_actual_weight' => $totalWeight,
            'total_points' => $totalPoints,
            'verified_at' => $verifiedAt ?? now(),
        ]);

        foreach ($items as $item) {
            DepositItem::factory()->create([
                'deposit_id' => $deposit->id,
                'waste_category_id' => $item['category']->id,
                'estimated_weight' => $item['weight'],
                'actual_weight' => $item['weight'],
                'points_per_kg' => $item['category']->points_per_kg,
                'points' => $item['points'],
            ]);
        }

        return $deposit;
    }

    public function test_partner_can_open_the_recap_page(): void
    {
        $partner = Partner::factory()->create();
        $plastic = $this->category('Plastik', 'plastik', 100);

        $this->settledDeposit($partner, [
            ['category' => $plastic, 'weight' => 2.5, 'points' => 250],
        ], status: DepositStatus::Verified);

        $this->actingAs($partner->user)
            ->get(route('partner.recap.index'))
            ->assertOk()
            ->assertSee('Rekap sampah')
            ->assertSee('Rekap per kategori')
            ->assertSee('Plastik')
            ->assertSee('2,50 kg')
            ->assertSee('250 poin');
    }

    public function test_guests_and_residents_cannot_open_the_partner_recap(): void
    {
        $this->get(route('partner.recap.index'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('partner.recap.index'))
            ->assertForbidden();
    }

    public function test_recap_only_counts_deposits_from_the_partner_location(): void
    {
        $partnerA = Partner::factory()->create();
        $partnerB = Partner::factory()->create();
        $plastic = $this->category('Plastik', 'plastik', 100);
        $paper = $this->category('Kertas', 'kertas', 50);

        $this->settledDeposit($partnerA, [
            ['category' => $plastic, 'weight' => 4.0, 'points' => 400],
        ], resident: User::factory()->create(['name' => 'Warga Mitra A']));

        $this->settledDeposit($partnerB, [
            ['category' => $paper, 'weight' => 9.0, 'points' => 450],
        ], resident: User::factory()->create(['name' => 'Warga Mitra B']));

        $this->actingAs($partnerA->user)
            ->get(route('partner.recap.index'))
            ->assertOk()
            ->assertSee('Warga Mitra A')
            ->assertSee('Plastik')
            ->assertDontSee('Warga Mitra B')
            ->assertDontSee('Kertas')
            ->assertDontSee('9,00 kg');
    }

    public function test_recap_only_counts_settled_deposits(): void
    {
        $partner = Partner::factory()->create();
        $plastic = $this->category('Plastik', 'plastik', 100);
        $paper = $this->category('Kertas', 'kertas', 50);
        $metal = $this->category('Logam', 'logam', 150);

        $this->settledDeposit($partner, [
            ['category' => $plastic, 'weight' => 3.0, 'points' => 300],
        ]);

        Deposit::factory()->create([
            'partner_id' => $partner->id,
            'status' => DepositStatus::Submitted,
            'total_estimated_weight' => 7.0,
        ]);

        Deposit::factory()->create([
            'partner_id' => $partner->id,
            'status' => DepositStatus::Rejected,
            'total_estimated_weight' => 5.0,
        ]);

        $this->actingAs($partner->user)
            ->get(route('partner.recap.index'))
            ->assertOk()
            ->assertSee('3,00 kg')
            ->assertDontSee('Kertas')
            ->assertDontSee('Logam')
            ->assertDontSee('7,00 kg')
            ->assertDontSee('5,00 kg');
    }

    public function test_period_filter_limits_the_recap_to_recent_verifications(): void
    {
        $partner = Partner::factory()->create();
        $plastic = $this->category('Plastik', 'plastik', 100);
        $paper = $this->category('Kertas', 'kertas', 50);

        $this->settledDeposit($partner, [
            ['category' => $plastic, 'weight' => 2.0, 'points' => 200],
        ], verifiedAt: now()->subDays(3), resident: User::factory()->create(['name' => 'Warga Baru']));

        $this->settledDeposit($partner, [
            ['category' => $paper, 'weight' => 5.0, 'points' => 250],
        ], verifiedAt: now()->subDays(45), resident: User::factory()->create(['name' => 'Warga Lama']));

        $this->actingAs($partner->user)
            ->get(route('partner.recap.index'))
            ->assertOk()
            ->assertSee('Warga Baru')
            ->assertSee('2,00 kg')
            ->assertDontSee('Warga Lama');

        $this->actingAs($partner->user)
            ->get(route('partner.recap.index', ['periode' => '7']))
            ->assertOk()
            ->assertSee('Warga Baru')
            ->assertDontSee('Warga Lama');

        $this->actingAs($partner->user)
            ->get(route('partner.recap.index', ['periode' => 'all']))
            ->assertOk()
            ->assertSee('Warga Baru')
            ->assertSee('Warga Lama')
            ->assertSee('7,00 kg');

        $this->actingAs($partner->user)
            ->get(route('partner.recap.index', ['periode' => '90']))
            ->assertOk()
            ->assertSee('Warga Lama');
    }

    public function test_an_invalid_period_falls_back_to_thirty_days(): void
    {
        $partner = Partner::factory()->create();
        $plastic = $this->category('Plastik', 'plastik', 100);

        $this->settledDeposit($partner, [
            ['category' => $plastic, 'weight' => 2.0, 'points' => 200],
        ], verifiedAt: now()->subDays(3), resident: User::factory()->create(['name' => 'Warga Terbaru']));

        $this->settledDeposit($partner, [
            ['category' => $plastic, 'weight' => 5.0, 'points' => 500],
        ], verifiedAt: now()->subDays(45), resident: User::factory()->create(['name' => 'Warga Terlama']));

        $this->actingAs($partner->user)
            ->get(route('partner.recap.index', ['periode' => 'sembarang']))
            ->assertOk()
            ->assertSee('Warga Terbaru')
            ->assertDontSee('Warga Terlama');
    }

    public function test_category_breakdown_aggregates_weight_points_and_share(): void
    {
        $partner = Partner::factory()->create();
        $plastic = $this->category('Plastik', 'plastik', 100);
        $paper = $this->category('Kertas', 'kertas', 50);

        $this->settledDeposit($partner, [
            ['category' => $plastic, 'weight' => 3.0, 'points' => 300],
            ['category' => $paper, 'weight' => 1.0, 'points' => 50],
        ], status: DepositStatus::Verified);

        $this->actingAs($partner->user)
            ->get(route('partner.recap.index'))
            ->assertOk()
            ->assertSee('Plastik')
            ->assertSee('Kertas')
            ->assertSee('3,00 kg')
            ->assertSee('1,00 kg')
            ->assertSee('75,0%')
            ->assertSee('25,0%')
            ->assertSee('300 poin')
            ->assertSee('50 poin');
    }

    public function test_recap_shows_an_empty_state_without_verified_deposits(): void
    {
        $partner = Partner::factory()->create();

        Deposit::factory()->create([
            'partner_id' => $partner->id,
            'status' => DepositStatus::Submitted,
        ]);

        $this->actingAs($partner->user)
            ->get(route('partner.recap.index'))
            ->assertOk()
            ->assertSee('Belum ada setoran terverifikasi')
            ->assertSee('Buka setoran masuk');
    }

    public function test_partner_without_a_location_sees_the_unlinked_state(): void
    {
        $user = User::factory()->partner()->create();

        $this->actingAs($user)
            ->get(route('partner.recap.index'))
            ->assertOk()
            ->assertSee('Akun mitra belum terhubung');
    }
}
