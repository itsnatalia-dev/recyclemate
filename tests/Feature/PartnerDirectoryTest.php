<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\WasteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_lists_active_partners_only(): void
    {
        $category = WasteCategory::factory()->create(['name' => 'Plastik']);
        $active = Partner::factory()->create(['location_name' => 'Bank Sampah Melati']);
        $active->wasteCategories()->attach($category);

        Partner::factory()->inactive()->create(['location_name' => 'Bank Sampah Tutup']);

        $response = $this->get('/mitra');

        $response
            ->assertOk()
            ->assertSee('Bank Sampah Melati')
            ->assertSee('Plastik')
            ->assertDontSee('Bank Sampah Tutup');
    }

    public function test_directory_shows_empty_state_without_active_partners(): void
    {
        $response = $this->get('/mitra');

        $response
            ->assertOk()
            ->assertSee('Belum ada mitra aktif');
    }
}
