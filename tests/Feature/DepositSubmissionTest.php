<?php

namespace Tests\Feature;

use App\Enums\DepositMethod;
use App\Enums\DepositStatus;
use App\Enums\WasteItemStatus;
use App\Models\Deposit;
use App\Models\Partner;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WasteItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepositSubmissionTest extends TestCase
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

    private function partnerAccepting(WasteCategory ...$categories): Partner
    {
        $partner = Partner::factory()->create();

        $partner->wasteCategories()->sync(
            array_map(fn (WasteCategory $category): int => $category->id, $categories)
        );

        return $partner;
    }

    /**
     * @param  array<int, WasteItem>  $items
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Partner $partner, array $items, array $overrides = []): array
    {
        return [
            'partner_id' => $partner->id,
            'method' => DepositMethod::Dropoff->value,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'item_ids' => array_map(fn (WasteItem $item): int => $item->id, $items),
            ...$overrides,
        ];
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('deposits.index'))->assertRedirect('/login');
        $this->get(route('deposits.create'))->assertRedirect('/login');
        $this->post(route('deposits.store'))->assertRedirect('/login');
    }

    public function test_only_residents_can_submit_deposits(): void
    {
        $this->actingAs(User::factory()->partner()->create())
            ->get(route('deposits.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('deposits.create'))
            ->assertForbidden();
    }

    public function test_create_screen_lists_only_draft_items(): void
    {
        $user = User::factory()->create();
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($category);

        WasteItem::factory()->for($user)->for($category, 'category')->create(['notes' => 'Draf botol plastik']);
        WasteItem::factory()->for($user)->for($category, 'category')->submitted()->create(['notes' => 'Sudah diajukan']);

        $this->actingAs($user)
            ->get(route('deposits.create'))
            ->assertOk()
            ->assertSee('Draf botol plastik')
            ->assertDontSee('Sudah diajukan')
            ->assertSee($partner->location_name);
    }

    public function test_resident_can_submit_a_deposit_that_groups_items_by_category(): void
    {
        $user = User::factory()->create();
        $plastic = $this->category('Plastik', 'plastik', 100);
        $paper = $this->category('Kertas', 'kertas', 60);
        $partner = $this->partnerAccepting($plastic, $paper);

        $bottles = WasteItem::factory()->for($user)->for($plastic, 'category')->create(['estimated_weight' => 1.50]);
        $cups = WasteItem::factory()->for($user)->for($plastic, 'category')->create(['estimated_weight' => 1.00]);
        $cardboard = WasteItem::factory()->for($user)->for($paper, 'category')->create(['estimated_weight' => 2.00]);

        $response = $this->actingAs($user)->post(route('deposits.store'), $this->payload($partner, [$bottles, $cups, $cardboard]));

        $deposit = Deposit::query()->firstOrFail();

        $response
            ->assertRedirect(route('deposits.show', $deposit))
            ->assertSessionHasNoErrors();

        $this->assertSame($user->id, $deposit->user_id);
        $this->assertSame($partner->id, $deposit->partner_id);
        $this->assertSame(DepositStatus::Submitted, $deposit->status);
        $this->assertSame('4.50', $deposit->total_estimated_weight);

        $this->assertDatabaseCount('deposit_items', 2);
        $this->assertDatabaseHas('deposit_items', [
            'deposit_id' => $deposit->id,
            'waste_category_id' => $plastic->id,
            'estimated_weight' => 2.50,
            'points_per_kg' => 100,
        ]);
        $this->assertDatabaseHas('deposit_items', [
            'deposit_id' => $deposit->id,
            'waste_category_id' => $paper->id,
            'estimated_weight' => 2.00,
            'points_per_kg' => 60,
        ]);

        foreach ([$bottles, $cups, $cardboard] as $item) {
            $this->assertDatabaseHas('waste_items', [
                'id' => $item->id,
                'deposit_id' => $deposit->id,
                'status' => WasteItemStatus::Submitted->value,
            ]);
        }
    }

    public function test_points_rate_is_snapshotted_when_submitting(): void
    {
        $user = User::factory()->create();
        $plastic = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($plastic);
        $item = WasteItem::factory()->for($user)->for($plastic, 'category')->create(['estimated_weight' => 2.00]);

        $this->actingAs($user)
            ->post(route('deposits.store'), $this->payload($partner, [$item]))
            ->assertSessionHasNoErrors();

        $plastic->update(['points_per_kg' => 250]);

        $this->assertDatabaseHas('deposit_items', [
            'waste_category_id' => $plastic->id,
            'points_per_kg' => 100,
        ]);
    }

    public function test_resident_cannot_include_another_residents_item(): void
    {
        $user = User::factory()->create();
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($category);
        $ownItem = WasteItem::factory()->for($user)->for($category, 'category')->create();
        $foreignItem = WasteItem::factory()->for(User::factory())->for($category, 'category')->create();

        $this->actingAs($user)
            ->post(route('deposits.store'), $this->payload($partner, [$ownItem, $foreignItem]))
            ->assertSessionHasErrors('item_ids.1');

        $this->assertDatabaseCount('deposits', 0);
        $this->assertSame(WasteItemStatus::Draft, $ownItem->refresh()->status);
    }

    public function test_partner_must_accept_every_selected_category(): void
    {
        $user = User::factory()->create();
        $plastic = $this->category('Plastik', 'plastik', 100);
        $glass = $this->category('Kaca', 'kaca', 80);
        $partner = $this->partnerAccepting($plastic);

        $bottles = WasteItem::factory()->for($user)->for($plastic, 'category')->create();
        $jars = WasteItem::factory()->for($user)->for($glass, 'category')->create();

        $this->actingAs($user)
            ->post(route('deposits.store'), $this->payload($partner, [$bottles, $jars]))
            ->assertSessionHasErrors('item_ids');

        $this->assertDatabaseCount('deposits', 0);
    }

    public function test_partner_must_be_active(): void
    {
        $user = User::factory()->create();
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($category);
        $partner->update(['is_active' => false]);
        $item = WasteItem::factory()->for($user)->for($category, 'category')->create();

        $this->actingAs($user)
            ->post(route('deposits.store'), $this->payload($partner, [$item]))
            ->assertSessionHasErrors('partner_id');

        $this->assertDatabaseCount('deposits', 0);
    }

    public function test_schedule_must_be_in_the_future(): void
    {
        $user = User::factory()->create();
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($category);
        $item = WasteItem::factory()->for($user)->for($category, 'category')->create();

        $this->actingAs($user)
            ->post(route('deposits.store'), $this->payload($partner, [$item], [
                'scheduled_at' => now()->subDay()->format('Y-m-d H:i:s'),
            ]))
            ->assertSessionHasErrors('scheduled_at');
    }

    public function test_at_least_one_item_is_required(): void
    {
        $user = User::factory()->create();
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($category);

        $this->actingAs($user)
            ->post(route('deposits.store'), $this->payload($partner, [], ['item_ids' => []]))
            ->assertSessionHasErrors('item_ids');
    }

    public function test_residents_only_see_their_own_deposits(): void
    {
        $user = User::factory()->create();
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($category);

        $ownDeposit = Deposit::factory()->create([
            'user_id' => $user->id,
            'partner_id' => $partner->id,
        ]);
        $foreignDeposit = Deposit::factory()->create(['partner_id' => $partner->id]);

        $this->actingAs($user)
            ->get(route('deposits.index'))
            ->assertOk()
            ->assertSee(route('deposits.show', $ownDeposit), false)
            ->assertDontSee(route('deposits.show', $foreignDeposit), false);
    }

    public function test_deposit_detail_is_limited_to_the_owner(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($category);
        $deposit = Deposit::factory()->create(['partner_id' => $partner->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('deposits.show', $deposit))
            ->assertForbidden();

        $this->actingAs($deposit->user)
            ->get(route('deposits.show', $deposit))
            ->assertOk();
    }

    public function test_resident_can_cancel_an_open_deposit_and_items_return_to_drafts(): void
    {
        $user = User::factory()->create();
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($category);
        $item = WasteItem::factory()->for($user)->for($category, 'category')->create(['estimated_weight' => 1.25]);

        $this->actingAs($user)
            ->post(route('deposits.store'), $this->payload($partner, [$item]))
            ->assertSessionHasNoErrors();

        $deposit = Deposit::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('deposits.cancel', $deposit))
            ->assertRedirect(route('deposits.show', $deposit));

        $deposit->refresh();
        $item->refresh();

        $this->assertSame(DepositStatus::Cancelled, $deposit->status);
        $this->assertNotNull($deposit->cancelled_at);
        $this->assertSame(WasteItemStatus::Draft, $item->status);
        $this->assertNull($item->deposit_id);
    }

    public function test_verified_deposits_cannot_be_cancelled(): void
    {
        $category = $this->category('Plastik', 'plastik', 100);
        $partner = $this->partnerAccepting($category);
        $deposit = Deposit::factory()->verified()->create(['partner_id' => $partner->id]);

        $this->actingAs($deposit->user)
            ->post(route('deposits.cancel', $deposit))
            ->assertForbidden();

        $this->assertSame(DepositStatus::Verified, $deposit->refresh()->status);
    }
}
