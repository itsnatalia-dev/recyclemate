<?php

namespace Tests\Feature;

use App\Enums\DepositMethod;
use App\Enums\DepositStatus;
use App\Enums\LedgerType;
use App\Enums\WasteItemStatus;
use App\Models\Deposit;
use App\Models\DepositItem;
use App\Models\Partner;
use App\Models\PointLedger;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WasteItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerDepositVerificationTest extends TestCase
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
     * @return array{0: Deposit, 1: array<int, DepositItem>}
     */
    private function depositFor(User $user, Partner $partner, WasteCategory ...$categories): array
    {
        $deposit = Deposit::factory()->create([
            'user_id' => $user->id,
            'partner_id' => $partner->id,
            'total_estimated_weight' => count($categories) * 2,
        ]);

        $items = array_map(fn (WasteCategory $category): DepositItem => DepositItem::factory()->create([
            'deposit_id' => $deposit->id,
            'waste_category_id' => $category->id,
            'estimated_weight' => 2.00,
            'points_per_kg' => $category->points_per_kg,
        ]), $categories);

        return [$deposit, $items];
    }

    /**
     * @param  array<int, DepositItem>  $items
     * @param  array<int, float|int|string>  $weights
     * @return array<string, mixed>
     */
    private function weights(array $items, array $weights): array
    {
        return [
            'actual_weights' => array_combine(
                array_map(fn (DepositItem $item): int => $item->id, $items),
                $weights,
            ),
        ];
    }

    public function test_partner_can_open_the_deposit_detail_page(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit] = $this->depositFor(User::factory()->create(), $partner, $category);

        $this->actingAs($partner->user)
            ->get(route('partner.deposits.show', $deposit))
            ->assertOk()
            ->assertSee('Konfirmasi setoran')
            ->assertSee('Tolak setoran');

        $deposit->update(['status' => DepositStatus::Confirmed]);

        $this->actingAs($partner->user)
            ->get(route('partner.deposits.show', $deposit))
            ->assertOk()
            ->assertSee('Verifikasi berat aktual')
            ->assertSee('Verifikasi &amp; beri poin', false);
    }

    public function test_partner_only_sees_deposits_for_their_own_location(): void
    {
        $partnerA = Partner::factory()->create();
        $partnerB = Partner::factory()->create();
        $residentA = User::factory()->create(['name' => 'Warga Mitra A']);
        $residentB = User::factory()->create(['name' => 'Warga Mitra B']);

        Deposit::factory()->create(['user_id' => $residentA->id, 'partner_id' => $partnerA->id]);
        Deposit::factory()->create(['user_id' => $residentB->id, 'partner_id' => $partnerB->id]);

        $this->actingAs($partnerA->user)
            ->get(route('partner.deposits.index'))
            ->assertOk()
            ->assertSee('Warga Mitra A')
            ->assertDontSee('Warga Mitra B');
    }

    public function test_residents_cannot_access_partner_deposit_pages(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit] = $this->depositFor(User::factory()->create(), $partner, $category);

        $this->actingAs(User::factory()->create())
            ->get(route('partner.deposits.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('partner.deposits.confirm', $deposit))
            ->assertForbidden();
    }

    public function test_partner_can_confirm_a_submitted_deposit(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit] = $this->depositFor(User::factory()->create(), $partner, $category);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.confirm', $deposit))
            ->assertRedirect(route('partner.deposits.show', $deposit));

        $this->assertSame(DepositStatus::Confirmed, $deposit->refresh()->status);
    }

    public function test_only_the_handling_partner_can_manage_a_deposit(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        $otherPartner = Partner::factory()->create();
        [$deposit] = $this->depositFor(User::factory()->create(), $partner, $category);

        $this->actingAs($otherPartner->user)
            ->post(route('partner.deposits.confirm', $deposit))
            ->assertForbidden();

        $this->actingAs($otherPartner->user)
            ->get(route('partner.deposits.show', $deposit))
            ->assertForbidden();

        $this->assertSame(DepositStatus::Submitted, $deposit->refresh()->status);
    }

    public function test_pickup_deposit_can_be_marked_as_picking_up(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit] = $this->depositFor(User::factory()->create(), $partner, $category);

        $deposit->update(['method' => DepositMethod::Pickup, 'status' => DepositStatus::Confirmed]);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.pickup', $deposit))
            ->assertRedirect(route('partner.deposits.show', $deposit));

        $this->assertSame(DepositStatus::PickingUp, $deposit->refresh()->status);
    }

    public function test_dropoff_deposit_cannot_start_a_pickup(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit] = $this->depositFor(User::factory()->create(), $partner, $category);

        $deposit->update(['status' => DepositStatus::Confirmed]);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.pickup', $deposit))
            ->assertForbidden();
    }

    public function test_verification_credits_points_automatically(): void
    {
        $resident = User::factory()->create(['point_balance' => 50]);
        $plastic = $this->category('Plastik', 'plastik', 100);
        $paper = $this->category('Kertas', 'kertas', 60);
        $partner = Partner::factory()->create();

        [$deposit, $items] = $this->depositFor($resident, $partner, $plastic, $paper);
        $deposit->update(['status' => DepositStatus::Confirmed]);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.verify', $deposit), $this->weights($items, [2.50, 1.25]))
            ->assertRedirect(route('partner.deposits.show', $deposit))
            ->assertSessionHasNoErrors();

        $deposit->refresh();

        $this->assertSame(DepositStatus::Verified, $deposit->status);
        $this->assertNotNull($deposit->verified_at);
        $this->assertSame('3.75', $deposit->total_actual_weight);
        $this->assertSame(325, $deposit->total_points);

        $this->assertSame('2.50', $items[0]->refresh()->actual_weight);
        $this->assertSame(250, $items[0]->points);
        $this->assertSame('1.25', $items[1]->refresh()->actual_weight);
        $this->assertSame(75, $items[1]->points);

        $this->assertSame(375, $resident->refresh()->point_balance);

        $ledger = PointLedger::query()->sole();

        $this->assertSame($resident->id, $ledger->user_id);
        $this->assertSame($deposit->id, $ledger->deposit_id);
        $this->assertSame(LedgerType::Credit, $ledger->type);
        $this->assertSame(325, $ledger->amount);
        $this->assertSame(375, $ledger->balance_after);
    }

    public function test_every_category_needs_an_actual_weight(): void
    {
        $plastic = $this->category('Plastik', 'plastik', 100);
        $paper = $this->category('Kertas', 'kertas', 60);
        $partner = Partner::factory()->create();

        [$deposit, $items] = $this->depositFor(User::factory()->create(), $partner, $plastic, $paper);
        $deposit->update(['status' => DepositStatus::Confirmed]);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.verify', $deposit), [
                'actual_weights' => [$items[0]->id => 2.00],
            ])
            ->assertSessionHasErrors('actual_weights');

        $this->assertSame(DepositStatus::Confirmed, $deposit->refresh()->status);
        $this->assertSame(0, PointLedger::query()->count());
    }

    public function test_deposit_must_be_confirmed_before_verification(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit, $items] = $this->depositFor(User::factory()->create(), $partner, $category);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.verify', $deposit), $this->weights($items, [2.00]))
            ->assertForbidden();

        $this->assertSame(DepositStatus::Submitted, $deposit->refresh()->status);
    }

    public function test_verification_cannot_be_repeated(): void
    {
        $resident = User::factory()->create();
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit, $items] = $this->depositFor($resident, $partner, $category);

        $deposit->update(['status' => DepositStatus::PickingUp]);

        $payload = $this->weights($items, [2.00]);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.verify', $deposit), $payload)
            ->assertSessionHasNoErrors();

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.verify', $deposit), $payload)
            ->assertForbidden();

        $this->assertSame(1, PointLedger::query()->count());
        $this->assertSame(200, $resident->refresh()->point_balance);
    }

    public function test_verified_deposit_can_be_completed(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit] = $this->depositFor(User::factory()->create(), $partner, $category);

        $deposit->update(['status' => DepositStatus::Verified]);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.complete', $deposit))
            ->assertRedirect(route('partner.deposits.show', $deposit));

        $this->assertSame(DepositStatus::Completed, $deposit->refresh()->status);
    }

    public function test_confirmed_deposit_cannot_be_completed_before_verification(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit] = $this->depositFor(User::factory()->create(), $partner, $category);

        $deposit->update(['status' => DepositStatus::Confirmed]);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.complete', $deposit))
            ->assertForbidden();
    }

    public function test_rejection_records_a_reason_and_returns_items_to_drafts(): void
    {
        $resident = User::factory()->create();
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit] = $this->depositFor($resident, $partner, $category);

        $wasteItem = WasteItem::factory()->for($resident)->for($category, 'category')->submitted()->create([
            'deposit_id' => $deposit->id,
        ]);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.reject', $deposit), [
                'rejection_reason' => 'Sampah masih bercampur.',
            ])
            ->assertRedirect(route('partner.deposits.show', $deposit));

        $deposit->refresh();
        $wasteItem->refresh();

        $this->assertSame(DepositStatus::Rejected, $deposit->status);
        $this->assertSame('Sampah masih bercampur.', $deposit->rejection_reason);
        $this->assertSame(WasteItemStatus::Draft, $wasteItem->status);
        $this->assertNull($wasteItem->deposit_id);
        $this->assertSame(0, PointLedger::query()->count());
    }

    public function test_rejection_requires_a_reason(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = Partner::factory()->create();
        [$deposit] = $this->depositFor(User::factory()->create(), $partner, $category);

        $this->actingAs($partner->user)
            ->post(route('partner.deposits.reject', $deposit), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(DepositStatus::Submitted, $deposit->refresh()->status);
    }
}
