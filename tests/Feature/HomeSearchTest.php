<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_search_has_live_suggestions(): void
    {
        $this->get('/')->assertOk()->assertSee('/search/suggest', false)->assertSee('x-model="q"', false);
    }
}
