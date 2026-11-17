<?php

namespace Tests\Feature;

use App\Enums\DepositStatus;
use App\Enums\LedgerType;
use App\Models\Deposit;
use App\Models\DepositItem;
use App\Models\Partner;
use App\Models\PointLedger;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    private function recordSettledDeposit(
        User $user,
        Partner $partner,
        WasteCategory $category,
        float $weight,
        int $pointsPerKg,
    ): Deposit {
        $points = (int) round($weight * $pointsPerKg);

        $deposit = Deposit::factory()->verified()->create([
            'user_id' => $user->id,
            'partner_id' => $partner->id,
            'total_estimated_weight' => $weight,
            'total_actual_weight' => $weight,
            'total_points' => $points,
        ]);

        DepositItem::factory()->create([
            'deposit_id' => $deposit->id,
            'waste_category_id' => $category->id,
            'estimated_weight' => $weight,
            'actual_weight' => $weight,
            'points_per_kg' => $pointsPerKg,
            'points' => $points,
        ]);

        return $deposit;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('history.index'))->assertRedirect('/login');
        $this->get(route('history.points'))->assertRedirect('/login');
    }

    public function test_only_residents_can_open_the_history_pages(): void
    {
        $this->actingAs(User::factory()->partner()->create())
            ->get(route('history.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('history.points'))
            ->assertForbidden();
    }

    public function test_impact_summary_only_counts_the_residents_verified_deposits(): void
    {
        $user = User::factory()->create();
        $partner = Partner::factory()->create();
        $plastic = WasteCategory::factory()->create(['name' => 'Plastik', 'points_per_kg' => 100]);
        $paper = WasteCategory::factory()->create(['name' => 'Kertas', 'points_per_kg' => 60]);

        $this->recordSettledDeposit($user, $partner, $plastic, 3.50, 100);
        $this->recordSettledDeposit($user, $partner, $paper, 1.50, 60);

        Deposit::factory()->create([
            'user_id' => $user->id,
            'partner_id' => $partner->id,
            'status' => DepositStatus::Submitted,
            'total_estimated_weight' => 10.00,
        ]);
        $this->recordSettledDeposit(User::factory()->create(), $partner, $plastic, 8.00, 100);

        $response = $this->actingAs($user)->get(route('history.index'));

        $response->assertOk()
            ->assertViewHas('totalWeight', 5.0)
            ->assertViewHas('totalPoints', 440)
            ->assertViewHas('settledCount', 2)
            ->assertViewHas('co2eSaved', 2.5);

        $impact = $response->viewData('categoryImpact');

        $this->assertCount(2, $impact);
        $this->assertSame('Plastik', $impact[0]['category']->name);
        $this->assertEquals(3.5, $impact[0]['weight']);
        $this->assertEquals(70.0, $impact[0]['share']);
        $this->assertSame(350, $impact[0]['points']);
        $this->assertSame('Kertas', $impact[1]['category']->name);
        $this->assertEquals(30.0, $impact[1]['share']);
    }

    public function test_history_list_is_limited_to_the_resident(): void
    {
        $user = User::factory()->create();
        $partner = Partner::factory()->create();

        $ownDeposit = Deposit::factory()->create([
            'user_id' => $user->id,
            'partner_id' => $partner->id,
        ]);
        $foreignDeposit = Deposit::factory()->create(['partner_id' => $partner->id]);

        $this->actingAs($user)
            ->get(route('history.index'))
            ->assertOk()
            ->assertSee(route('deposits.show', $ownDeposit), false)
            ->assertDontSee(route('deposits.show', $foreignDeposit), false);
    }

    public function test_status_filter_limits_the_deposit_list(): void
    {
        $user = User::factory()->create();
        $partner = Partner::factory()->create();

        $openDeposit = Deposit::factory()->create([
            'user_id' => $user->id,
            'partner_id' => $partner->id,
        ]);
        $cancelledDeposit = Deposit::factory()->cancelled()->create([
            'user_id' => $user->id,
            'partner_id' => $partner->id,
        ]);

        $filtered = $this->actingAs($user)->get(route('history.index', ['status' => 'cancelled']));

        $filtered->assertOk()
            ->assertViewHas('status', DepositStatus::Cancelled);

        $this->assertSame([$cancelledDeposit->id], $filtered->viewData('deposits')->pluck('id')->all());

        $invalid = $this->actingAs($user)->get(route('history.index', ['status' => 'tidak-dikenal']));

        $invalid->assertOk()->assertViewHas('status', null);
        $this->assertEqualsCanonicalizing(
            [$openDeposit->id, $cancelledDeposit->id],
            $invalid->viewData('deposits')->pluck('id')->all()
        );
    }

    public function test_points_page_lists_only_the_residents_ledger_entries(): void
    {
        $user = User::factory()->create(['point_balance' => 300]);
        $deposit = Deposit::factory()->create([
            'user_id' => $user->id,
            'partner_id' => Partner::factory()->create()->id,
        ]);

        PointLedger::factory()->create([
            'user_id' => $user->id,
            'deposit_id' => $deposit->id,
            'type' => LedgerType::Credit,
            'amount' => 500,
            'balance_after' => 500,
            'description' => 'Poin dari setoran pertama',
        ]);
        PointLedger::factory()->create([
            'user_id' => $user->id,
            'type' => LedgerType::Debit,
            'amount' => 200,
            'balance_after' => 300,
            'description' => 'Penukaran reward contoh',
        ]);
        PointLedger::factory()->create([
            'user_id' => User::factory()->create()->id,
            'type' => LedgerType::Credit,
            'amount' => 999,
            'balance_after' => 999,
            'description' => 'Milik warga lain',
        ]);

        $response = $this->actingAs($user)->get(route('history.points'));

        $response->assertOk()
            ->assertViewHas('balance', 300)
            ->assertViewHas('totalCredit', 500)
            ->assertViewHas('totalDebit', 200)
            ->assertSee('Poin dari setoran pertama')
            ->assertSee('Penukaran reward contoh')
            ->assertDontSee('Milik warga lain')
            ->assertSee(route('deposits.show', $deposit), false);

        $this->assertCount(2, $response->viewData('entries'));
    }

    public function test_empty_history_pages_show_guidance(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('history.index'))
            ->assertOk()
            ->assertSee('Belum ada setoran')
            ->assertSee('Dampakmu akan muncul');

        $this->actingAs($user)
            ->get(route('history.points'))
            ->assertOk()
            ->assertSee('Belum ada mutasi poin');
    }
}
