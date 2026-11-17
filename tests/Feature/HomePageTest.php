<?php

namespace Tests\Feature;

use Database\Seeders\WasteCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_is_displayed(): void
    {
        $this->seed(WasteCategorySeeder::class);

        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('RecycleMate')
            ->assertSee('Plastik');
    }
}
