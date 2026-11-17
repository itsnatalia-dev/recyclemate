<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WasteItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WasteItemTest extends TestCase
{
    use RefreshDatabase;

    private function category(array $attributes = []): WasteCategory
    {
        return WasteCategory::factory()->create([
            'name' => 'Plastik',
            'slug' => 'plastik',
            'points_per_kg' => 100,
            ...$attributes,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('waste-items.index'))->assertRedirect('/login');
        $this->get(route('waste-items.create'))->assertRedirect('/login');
    }

    public function test_only_residents_can_access_waste_items(): void
    {
        $category = $this->category();

        $this->actingAs(User::factory()->partner()->create())
            ->get(route('waste-items.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('waste-items.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->partner()->create())
            ->post(route('waste-items.store'), [
                'waste_category_id' => $category->id,
                'estimated_weight' => 1,
                'quantity' => 1,
            ])
            ->assertForbidden();
    }

    public function test_residents_only_see_their_own_items(): void
    {
        $user = User::factory()->create();
        $category = $this->category();

        WasteItem::factory()->for($user)->for($category, 'category')->create(['notes' => 'Catatan milik saya']);
        WasteItem::factory()->for(User::factory())->for($category, 'category')->create(['notes' => 'Catatan orang lain']);

        $this->actingAs($user)
            ->get(route('waste-items.index'))
            ->assertOk()
            ->assertSee('Catatan milik saya')
            ->assertDontSee('Catatan orang lain');
    }

    public function test_create_screen_is_displayed(): void
    {
        $category = $this->category();

        $this->actingAs(User::factory()->create())
            ->get(route('waste-items.create'))
            ->assertOk()
            ->assertSee('Catat sampah')
            ->assertSee($category->name);
    }

    public function test_resident_can_record_a_waste_item(): void
    {
        $user = User::factory()->create();
        $category = $this->category();

        $response = $this->actingAs($user)->post(route('waste-items.store'), [
            'waste_category_id' => $category->id,
            'estimated_weight' => '2.50',
            'quantity' => 3,
            'notes' => 'Botol sudah dibersihkan.',
        ]);

        $response
            ->assertRedirect(route('waste-items.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('waste_items', [
            'user_id' => $user->id,
            'waste_category_id' => $category->id,
            'estimated_weight' => 2.50,
            'quantity' => 3,
            'notes' => 'Botol sudah dibersihkan.',
            'status' => 'draft',
        ]);
    }

    public function test_photo_is_stored_on_the_public_disk(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $category = $this->category();

        $this->actingAs($user)->post(route('waste-items.store'), [
            'waste_category_id' => $category->id,
            'estimated_weight' => 1.25,
            'quantity' => 1,
            'photo' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertSessionHasNoErrors();

        $item = WasteItem::query()->firstOrFail();

        $this->assertNotNull($item->photo_path);
        Storage::disk('public')->assertExists($item->photo_path);
    }

    public function test_category_must_accept_points(): void
    {
        $user = User::factory()->create();
        $withoutPoints = $this->category(['name' => 'Organik', 'slug' => 'organik', 'points_per_kg' => 0]);
        $inactive = $this->category(['name' => 'Kaca', 'slug' => 'kaca', 'is_active' => false]);

        $this->actingAs($user)->post(route('waste-items.store'), [
            'waste_category_id' => $withoutPoints->id,
            'estimated_weight' => 2,
            'quantity' => 1,
        ])->assertSessionHasErrors('waste_category_id');

        $this->actingAs($user)->post(route('waste-items.store'), [
            'waste_category_id' => $inactive->id,
            'estimated_weight' => 2,
            'quantity' => 1,
        ])->assertSessionHasErrors('waste_category_id');

        $this->assertDatabaseCount('waste_items', 0);
    }

    public function test_weight_and_quantity_are_validated(): void
    {
        $user = User::factory()->create();
        $category = $this->category();

        $this->actingAs($user)->post(route('waste-items.store'), [
            'waste_category_id' => $category->id,
            'estimated_weight' => 0,
            'quantity' => 0,
        ])->assertSessionHasErrors(['estimated_weight', 'quantity']);

        $this->assertDatabaseCount('waste_items', 0);
    }

    public function test_resident_can_open_the_edit_screen_for_their_draft(): void
    {
        $user = User::factory()->create();
        $category = $this->category();

        $item = WasteItem::factory()->for($user)->for($category, 'category')->create([
            'estimated_weight' => 3.5,
            'quantity' => 4,
            'notes' => 'Kardus dilipat.',
        ]);

        $this->actingAs($user)
            ->get(route('waste-items.edit', $item))
            ->assertOk()
            ->assertSee('Edit catatan sampah')
            ->assertSee('Kardus dilipat.')
            ->assertSee('3.5');
    }

    public function test_resident_can_update_their_draft(): void
    {
        $user = User::factory()->create();
        $category = $this->category();
        $otherCategory = $this->category(['name' => 'Kertas', 'slug' => 'kertas', 'points_per_kg' => 60]);

        $item = WasteItem::factory()->for($user)->for($category, 'category')->create();

        $response = $this->actingAs($user)->put(route('waste-items.update', $item), [
            'waste_category_id' => $otherCategory->id,
            'estimated_weight' => '4.75',
            'quantity' => 6,
            'notes' => 'Sudah dipilah.',
        ]);

        $response
            ->assertRedirect(route('waste-items.index'))
            ->assertSessionHasNoErrors();

        $item->refresh();

        $this->assertSame($otherCategory->id, $item->waste_category_id);
        $this->assertSame('4.75', $item->estimated_weight);
        $this->assertSame(6, $item->quantity);
        $this->assertSame('Sudah dipilah.', $item->notes);
    }

    public function test_resident_cannot_update_another_residents_item(): void
    {
        $user = User::factory()->create();
        $category = $this->category();
        $item = WasteItem::factory()->for(User::factory())->for($category, 'category')->create();

        $this->actingAs($user)
            ->get(route('waste-items.edit', $item))
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('waste-items.update', $item), [
                'waste_category_id' => $category->id,
                'estimated_weight' => 2,
                'quantity' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('waste-items.destroy', $item))
            ->assertForbidden();
    }

    public function test_submitted_items_cannot_be_updated_or_deleted_by_owner(): void
    {
        $user = User::factory()->create();
        $category = $this->category();
        $item = WasteItem::factory()->for($user)->for($category, 'category')->submitted()->create();

        $this->actingAs($user)
            ->put(route('waste-items.update', $item), [
                'waste_category_id' => $category->id,
                'estimated_weight' => 2,
                'quantity' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('waste-items.destroy', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('waste_items', ['id' => $item->id]);
    }

    public function test_resident_can_delete_a_draft_and_its_photo(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $category = $this->category();

        Storage::disk('public')->put('waste-items/foto.jpg', 'contoh');

        $item = WasteItem::factory()->for($user)->for($category, 'category')->create([
            'photo_path' => 'waste-items/foto.jpg',
        ]);

        $this->actingAs($user)
            ->delete(route('waste-items.destroy', $item))
            ->assertRedirect(route('waste-items.index'));

        $this->assertDatabaseMissing('waste_items', ['id' => $item->id]);
        Storage::disk('public')->assertMissing('waste-items/foto.jpg');
    }
}
