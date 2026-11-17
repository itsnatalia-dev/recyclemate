<?php

namespace Tests\Feature;

use App\Enums\DepositMethod;
use App\Models\Deposit;
use App\Models\DepositItem;
use App\Models\Partner;
use App\Models\Redemption;
use App\Models\Reward;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WasteItem;
use App\Notifications\InAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function partnerFor(User $user, WasteCategory ...$categories): Partner
    {
        $partner = Partner::factory()->create(['user_id' => $user->id]);

        $partner->wasteCategories()->sync(
            array_map(fn (WasteCategory $category): int => $category->id, $categories)
        );

        return $partner;
    }

    /**
     * @param  array<int, WasteItem>  $items
     * @return array<string, mixed>
     */
    private function depositPayload(Partner $partner, array $items): array
    {
        return [
            'partner_id' => $partner->id,
            'method' => DepositMethod::Dropoff->value,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'item_ids' => array_map(fn (WasteItem $item): int => $item->id, $items),
        ];
    }

    public function test_guests_cannot_open_notifications(): void
    {
        $this->get(route('notifications.index'))->assertRedirect('/login');
    }

    public function test_submitting_a_deposit_notifies_the_partner_account(): void
    {
        $resident = User::factory()->create();
        $partnerUser = User::factory()->partner()->create();
        $category = WasteCategory::factory()->create();
        $partner = $this->partnerFor($partnerUser, $category);
        $item = WasteItem::factory()->for($resident)->for($category, 'category')->create();

        $this->actingAs($resident)
            ->post(route('deposits.store'), $this->depositPayload($partner, [$item]))
            ->assertSessionHasNoErrors();

        $deposit = Deposit::query()->firstOrFail();
        $notification = $partnerUser->notifications()->firstOrFail();

        $this->assertSame('Setoran baru', $notification->data['title']);
        $this->assertStringContainsString("setoran #{$deposit->id}", $notification->data['message']);
        $this->assertSame(route('partner.deposits.show', $deposit), $notification->data['url']);
    }

    public function test_confirming_a_deposit_notifies_the_resident(): void
    {
        $resident = User::factory()->create();
        $partnerUser = User::factory()->partner()->create();
        $partner = $this->partnerFor($partnerUser);
        $deposit = Deposit::factory()->create([
            'user_id' => $resident->id,
            'partner_id' => $partner->id,
        ]);

        $this->actingAs($partnerUser)
            ->post(route('partner.deposits.confirm', $deposit))
            ->assertSessionHasNoErrors();

        $notification = $resident->notifications()->firstOrFail();

        $this->assertSame('Setoran dikonfirmasi', $notification->data['title']);
        $this->assertStringContainsString($partner->location_name, $notification->data['message']);
        $this->assertSame(route('deposits.show', $deposit), $notification->data['url']);
    }

    public function test_starting_pickup_notifies_the_resident(): void
    {
        $resident = User::factory()->create();
        $partnerUser = User::factory()->partner()->create();
        $partner = $this->partnerFor($partnerUser);
        $deposit = Deposit::factory()->pickup()->confirmed()->create([
            'user_id' => $resident->id,
            'partner_id' => $partner->id,
        ]);

        $this->actingAs($partnerUser)
            ->post(route('partner.deposits.pickup', $deposit))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'Sampah sedang dijemput',
            $resident->notifications()->firstOrFail()->data['title']
        );
    }

    public function test_rejecting_a_deposit_notifies_the_resident_with_the_reason(): void
    {
        $resident = User::factory()->create();
        $partnerUser = User::factory()->partner()->create();
        $partner = $this->partnerFor($partnerUser);
        $deposit = Deposit::factory()->create([
            'user_id' => $resident->id,
            'partner_id' => $partner->id,
        ]);

        $this->actingAs($partnerUser)
            ->post(route('partner.deposits.reject', $deposit), [
                'rejection_reason' => 'Sampah masih tercampur dan basah.',
            ])
            ->assertSessionHasNoErrors();

        $notification = $resident->notifications()->firstOrFail();

        $this->assertSame('Setoran ditolak', $notification->data['title']);
        $this->assertStringContainsString('Sampah masih tercampur dan basah.', $notification->data['message']);
    }

    public function test_verifying_a_deposit_notifies_the_resident_about_the_points(): void
    {
        $resident = User::factory()->create();
        $partnerUser = User::factory()->partner()->create();
        $partner = $this->partnerFor($partnerUser);
        $deposit = Deposit::factory()->confirmed()->create([
            'user_id' => $resident->id,
            'partner_id' => $partner->id,
        ]);
        $item = DepositItem::factory()->create([
            'deposit_id' => $deposit->id,
            'actual_weight' => null,
            'points' => 0,
        ]);

        $this->actingAs($partnerUser)
            ->post(route('partner.deposits.verify', $deposit), [
                'actual_weights' => [$item->id => 2.00],
            ])
            ->assertSessionHasNoErrors();

        $title = $resident->notifications()->firstOrFail()->data['title'];

        $this->assertSame('Setoran diverifikasi', $title);
    }

    public function test_completing_a_deposit_notifies_the_resident(): void
    {
        $resident = User::factory()->create();
        $partnerUser = User::factory()->partner()->create();
        $partner = $this->partnerFor($partnerUser);
        $deposit = Deposit::factory()->verified()->create([
            'user_id' => $resident->id,
            'partner_id' => $partner->id,
        ]);

        $this->actingAs($partnerUser)
            ->post(route('partner.deposits.complete', $deposit))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'Setoran selesai',
            $resident->notifications()->firstOrFail()->data['title']
        );
    }

    public function test_a_resident_cancellation_notifies_the_partner_account(): void
    {
        $resident = User::factory()->create();
        $partnerUser = User::factory()->partner()->create();
        $partner = $this->partnerFor($partnerUser);
        $deposit = Deposit::factory()->create([
            'user_id' => $resident->id,
            'partner_id' => $partner->id,
        ]);

        $this->actingAs($resident)
            ->post(route('deposits.cancel', $deposit))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'Setoran dibatalkan',
            $partnerUser->notifications()->firstOrFail()->data['title']
        );
    }

    public function test_a_reward_redemption_notifies_every_admin(): void
    {
        $adminOne = User::factory()->admin()->create();
        $adminTwo = User::factory()->admin()->create();
        $resident = User::factory()->create(['point_balance' => 1000]);
        $reward = Reward::factory()->create(['points_cost' => 500, 'stock' => 5]);

        $this->actingAs($resident)
            ->post(route('redemptions.store', $reward))
            ->assertSessionHasNoErrors();

        foreach ([$adminOne, $adminTwo] as $admin) {
            $notification = $admin->notifications()->firstOrFail();

            $this->assertSame('Penukaran reward baru', $notification->data['title']);
            $this->assertSame(route('admin.redemptions.index'), $notification->data['url']);
        }
    }

    public function test_admin_fulfilling_a_redemption_notifies_the_resident(): void
    {
        $admin = User::factory()->admin()->create();
        $resident = User::factory()->create(['point_balance' => 1000]);
        $reward = Reward::factory()->create(['points_cost' => 500, 'stock' => 5]);

        Redemption::redeem($resident, $reward);
        $redemption = Redemption::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.redemptions.fulfill', $redemption))
            ->assertSessionHasNoErrors();

        $notification = $resident->notifications()->firstOrFail();

        $this->assertSame('Reward sudah dipenuhi', $notification->data['title']);
        $this->assertSame(route('redemptions.index'), $notification->data['url']);
    }

    public function test_admin_cancelling_a_redemption_notifies_the_resident(): void
    {
        $admin = User::factory()->admin()->create();
        $resident = User::factory()->create(['point_balance' => 1000]);
        $reward = Reward::factory()->create(['points_cost' => 500, 'stock' => 5]);

        Redemption::redeem($resident, $reward);
        $redemption = Redemption::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.redemptions.cancel', $redemption))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'Penukaran reward dibatalkan',
            $resident->notifications()->firstOrFail()->data['title']
        );
    }

    public function test_notification_page_only_lists_the_users_own_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $user->notify(new InAppNotification('Pesan untuk saya', 'Isi pesan saya.', route('notifications.index')));
        $other->notify(new InAppNotification('Pesan warga lain', 'Isi pesan lain.', route('notifications.index')));

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pesan untuk saya')
            ->assertDontSee('Pesan warga lain');
    }

    public function test_reading_a_notification_marks_it_read_and_redirects_to_its_url(): void
    {
        $user = User::factory()->create();
        $user->notify(new InAppNotification('Judul uji', 'Isi uji.', route('history.index')));

        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('history.index'));

        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_users_cannot_read_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $owner->notify(new InAppNotification('Milik orang', 'Isi.', route('notifications.index')));

        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->refresh()->read_at);
    }

    public function test_all_notifications_can_be_marked_as_read_at_once(): void
    {
        $user = User::factory()->create();

        $user->notify(new InAppNotification('Satu', 'Isi satu.', route('notifications.index')));
        $user->notify(new InAppNotification('Dua', 'Isi dua.', route('notifications.index')));

        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status');

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_every_role_can_open_their_own_notification_page(): void
    {
        $partnerUser = User::factory()->partner()->create();
        $partnerUser->notify(new InAppNotification('Untuk mitra', 'Isi mitra.', route('notifications.index')));

        $this->actingAs($partnerUser)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Untuk mitra');
    }
}
