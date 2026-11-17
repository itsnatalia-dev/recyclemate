<?php

namespace Tests\Feature;

use App\Models\WasteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_guide_index_lists_active_categories(): void
    {
        WasteCategory::factory()->create([
            'name' => 'Plastik',
            'slug' => 'plastik',
            'examples' => 'Botol PET dan gelas plastik',
        ]);

        WasteCategory::factory()->inactive()->create([
            'name' => 'Kategori Nonaktif',
            'slug' => 'nonaktif',
        ]);

        $response = $this->get('/panduan');

        $response
            ->assertOk()
            ->assertSee('Plastik')
            ->assertSee('Botol PET dan gelas plastik')
            ->assertDontSee('Kategori Nonaktif');
    }

    public function test_guide_search_matches_name_and_examples(): void
    {
        WasteCategory::factory()->create([
            'name' => 'Plastik',
            'slug' => 'plastik',
            'description' => 'Kemasan ringan.',
            'examples' => 'Botol air mineral',
        ]);

        WasteCategory::factory()->create([
            'name' => 'Logam',
            'slug' => 'logam',
            'description' => 'Bahan keras.',
            'examples' => 'Kaleng aluminium',
        ]);

        $response = $this->get('/panduan?q=kaleng');

        $response
            ->assertOk()
            ->assertSee('Logam')
            ->assertSee('Kaleng aluminium')
            ->assertDontSee('Botol air mineral');
    }

    public function test_guide_detail_displays_sorting_and_cleaning_guides(): void
    {
        $category = WasteCategory::factory()->create([
            'name' => 'Kaca',
            'slug' => 'kaca',
            'description' => 'Botol kaca dan toples.',
            'examples' => 'Botol kecap, toples selai',
            'sorting_guide' => 'Bungkus pecahan dengan kertas tebal.',
            'cleaning_guide' => 'Bilas botol utuh lalu keringkan.',
            'points_per_kg' => 40,
        ]);

        $response = $this->get(route('guide.show', $category));

        $response
            ->assertOk()
            ->assertSee('Kaca')
            ->assertSee('Bungkus pecahan dengan kertas tebal.')
            ->assertSee('Bilas botol utuh lalu keringkan.')
            ->assertSee('poin per kilogram')
            ->assertSee('40');
    }

    public function test_inactive_category_detail_returns_not_found(): void
    {
        $category = WasteCategory::factory()->inactive()->create();

        $this->get(route('guide.show', $category))->assertNotFound();
    }
}
