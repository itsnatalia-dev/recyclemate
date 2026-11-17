<?php

namespace Tests\Feature;

use App\Enums\LedgerType;
use App\Enums\RedemptionStatus;
use App\Models\Redemption;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardRedemptionTest extends TestCase
{
    use RefreshDatabase;

    private function reward(array $attributes = []): Reward
    {
        return Reward::factory()->create([
            'name' => 'Voucher Uji',
            'points_cost' => 500,
            'stock' => 5,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('rewards.index'))->assertRedirect('/login');
        $this->get(route('redemptions.index'))->assertRedirect('/login');
        $this->post(route('redemptions.store', $this->reward()))->assertRedirect('/login');
    }

    public function test_only_residents_can_browse_and_redeem_rewards(): void
    {
        $reward = $this->reward();

        $this->actingAs(User::factory()->partner()->create())
            ->get(route('rewards.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('redemptions.store', $reward))
            ->assertForbidden();
    }

    public function test_catalog_lists_only_active_rewards(): void
    {
        $user = User::factory()->create(['point_balance' => 250]);

        $this->reward(['name' => 'Voucher Aktif']);
        $this->reward(['name' => 'Voucher Nonaktif', 'is_active' => false]);

        $this->actingAs($user)
            ->get(route('rewards.index'))
            ->assertOk()
            ->assertSee('Voucher Aktif')
            ->assertDontSee('Voucher Nonaktif')
            ->assertSee('Poin belum cukup', false);
    }

    public function test_redeeming_a_reward_debits_points_and_reserves_stock(): void
    {
        $user = User::factory()->create(['point_balance' => 1000]);
        $reward = $this->reward();

        $this->actingAs($user)
            ->post(route('redemptions.store', $reward))
            ->assertRedirect(route('redemptions.index'))
            ->assertSessionHas('status');

        $redemption = Redemption::query()->firstOrFail();

        $this->assertSame($user->id, $redemption->user_id);
        $this->assertSame(RedemptionStatus::Pending, $redemption->status);
        $this->assertSame(500, $redemption->points_spent);
        $this->assertSame(500, $user->refresh()->point_balance);
        $this->assertSame(4, $reward->refresh()->stock);

        $this->assertDatabaseHas('point_ledgers', [
            'user_id' => $user->id,
            'redemption_id' => $redemption->id,
            'type' => LedgerType::Debit->value,
            'amount' => 500,
            'balance_after' => 500,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'redemption.created',
            'subject_type' => $redemption->getMorphClass(),
            'subject_id' => $redemption->id,
        ]);
    }

    public function test_redeeming_requires_enough_points(): void
    {
        $user = User::factory()->create(['point_balance' => 100]);
        $reward = $this->reward();

        $this->actingAs($user)
            ->from(route('rewards.index'))
            ->post(route('redemptions.store', $reward))
            ->assertRedirect(route('rewards.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('redemptions', 0);
        $this->assertSame(100, $user->refresh()->point_balance);
        $this->assertSame(5, $reward->refresh()->stock);
    }

    public function test_out_of_stock_rewards_cannot_be_redeemed(): void
    {
        $user = User::factory()->create(['point_balance' => 1000]);
        $reward = $this->reward(['stock' => 0]);

        $this->actingAs($user)
            ->from(route('rewards.index'))
            ->post(route('redemptions.store', $reward))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('redemptions', 0);
        $this->assertSame(1000, $user->refresh()->point_balance);
    }

    public function test_inactive_rewards_cannot_be_redeemed(): void
    {
        $user = User::factory()->create(['point_balance' => 1000]);
        $reward = $this->reward(['is_active' => false]);

        $this->actingAs($user)
            ->from(route('rewards.index'))
            ->post(route('redemptions.store', $reward))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('redemptions', 0);
    }

    public function test_resident_can_cancel_a_pending_redemption_and_get_a_refund(): void
    {
        $user = User::factory()->create(['point_balance' => 1000]);
        $reward = $this->reward();

        $this->actingAs($user)->post(route('redemptions.store', $reward))->assertSessionHasNoErrors();

        $redemption = Redemption::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('redemptions.cancel', $redemption))
            ->assertRedirect(route('redemptions.index'))
            ->assertSessionHas('status');

        $this->assertSame(RedemptionStatus::Cancelled, $redemption->refresh()->status);
        $this->assertSame(1000, $user->refresh()->point_balance);
        $this->assertSame(5, $reward->refresh()->stock);

        $this->assertDatabaseHas('point_ledgers', [
            'user_id' => $user->id,
            'redemption_id' => $redemption->id,
            'type' => LedgerType::Credit->value,
            'amount' => 500,
            'balance_after' => 1000,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'redemption.cancelled',
            'subject_id' => $redemption->id,
        ]);
    }

    public function test_fulfilled_redemptions_cannot_be_cancelled(): void
    {
        $redemption = Redemption::factory()->create(['status' => RedemptionStatus::Fulfilled]);

        $this->actingAs($redemption->user)
            ->post(route('redemptions.cancel', $redemption))
            ->assertForbidden();

        $this->assertSame(RedemptionStatus::Fulfilled, $redemption->refresh()->status);
    }

    public function test_residents_cannot_cancel_another_residents_redemption(): void
    {
        $redemption = Redemption::factory()->create(['status' => RedemptionStatus::Pending]);

        $this->actingAs(User::factory()->create())
            ->post(route('redemptions.cancel', $redemption))
            ->assertForbidden();

        $this->assertSame(RedemptionStatus::Pending, $redemption->refresh()->status);
    }

    public function test_redemption_history_is_limited_to_the_resident(): void
    {
        $user = User::factory()->create(['point_balance' => 500]);

        $own = Redemption::factory()->create([
            'user_id' => $user->id,
            'reward_id' => $this->reward(['name' => 'Reward Milik Sendiri'])->id,
        ]);
        Redemption::factory()->create([
            'reward_id' => $this->reward(['name' => 'Reward Warga Lain'])->id,
        ]);

        $this->actingAs($user)
            ->get(route('redemptions.index'))
            ->assertOk()
            ->assertSee('Reward Milik Sendiri')
            ->assertDontSee('Reward Warga Lain')
            ->assertSee('Batalkan')
            ->assertSee(number_format($own->points_spent, 0, ',', '.'));
    }

    public function test_only_admins_can_open_the_redemption_queue(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.redemptions.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.redemptions.index'))
            ->assertOk()
            ->assertSee('Daftar penukaran');
    }

    public function test_admin_queue_defaults_to_pending_and_filters_by_status(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = Redemption::factory()->create([
            'reward_id' => $this->reward(['name' => 'Reward Menunggu'])->id,
        ]);
        $cancelled = Redemption::factory()->create([
            'status' => RedemptionStatus::Cancelled,
            'reward_id' => $this->reward(['name' => 'Reward Dibatalkan'])->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.redemptions.index'))
            ->assertOk()
            ->assertSee('Reward Menunggu')
            ->assertDontSee('Reward Dibatalkan');

        $this->actingAs($admin)
            ->get(route('admin.redemptions.index', ['status' => 'cancelled']))
            ->assertOk()
            ->assertSee('Reward Dibatalkan')
            ->assertDontSee('Reward Menunggu');

        $this->assertSame(RedemptionStatus::Pending, $pending->refresh()->status);
        $this->assertSame(RedemptionStatus::Cancelled, $cancelled->refresh()->status);
    }

    public function test_admin_can_fulfill_a_pending_redemption(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['point_balance' => 1000]);
        $reward = $this->reward();

        Redemption::redeem($user, $reward);
        $redemption = Redemption::query()->firstOrFail();

        $this->actingAs($admin)
            ->from(route('admin.redemptions.index'))
            ->post(route('admin.redemptions.fulfill', $redemption))
            ->assertRedirect(route('admin.redemptions.index'))
            ->assertSessionHas('status');

        $this->assertSame(RedemptionStatus::Fulfilled, $redemption->refresh()->status);
        $this->assertSame(500, $user->refresh()->point_balance);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'redemption.fulfilled',
            'subject_id' => $redemption->id,
        ]);
    }

    public function test_admin_can_cancel_a_pending_redemption_and_refund_the_resident(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['point_balance' => 1000]);
        $reward = $this->reward();

        Redemption::redeem($user, $reward);
        $redemption = Redemption::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.redemptions.cancel', $redemption))
            ->assertSessionHas('status');

        $this->assertSame(RedemptionStatus::Cancelled, $redemption->refresh()->status);
        $this->assertSame(1000, $user->refresh()->point_balance);
        $this->assertSame(5, $reward->refresh()->stock);
    }

    public function test_a_redemption_cannot_be_processed_twice(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['point_balance' => 1000]);
        $reward = $this->reward();

        Redemption::redeem($user, $reward);
        $redemption = Redemption::query()->firstOrFail();
        $redemption->fulfill();

        $this->actingAs($admin)
            ->from(route('admin.redemptions.index'))
            ->post(route('admin.redemptions.fulfill', $redemption))
            ->assertSessionHas('error');

        $this->assertSame(RedemptionStatus::Fulfilled, $redemption->refresh()->status);
        $this->assertSame(500, $user->refresh()->point_balance);
    }

    public function test_reward_catalog_marks_out_of_stock_rewards(): void
    {
        $user = User::factory()->create(['point_balance' => 5000]);
        $this->reward(['name' => 'Reward Habis', 'stock' => 0]);

        $this->actingAs($user)
            ->get(route('rewards.index'))
            ->assertOk()
            ->assertSee('Reward Habis')
            ->assertSee('Stok habis');
    }

    public function test_redemption_status_labels_and_badges_are_available(): void
    {
        $this->assertSame('Menunggu', RedemptionStatus::Pending->label());
        $this->assertSame('badge-success', RedemptionStatus::Fulfilled->badge());
        $this->assertTrue(RedemptionStatus::Pending->isPending());
        $this->assertFalse(RedemptionStatus::Cancelled->isPending());
    }
}
