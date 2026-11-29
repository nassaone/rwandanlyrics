<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifiedBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_claimed_artists_get_a_verified_mark_in_lists_and_search_and_others_do_not(): void
    {
        $claimed = Artist::factory()->published()->create(['name' => 'Claimed Star']);
        $claimed->forceFill(['claimed_by' => User::factory()->create()->id])->save();

        $this->get('/artists')->assertOk()->assertSee('Claimed Star')->assertSee('Verified');
        $this->get('/search?q=Claimed')->assertOk()->assertSee('Claimed Star')->assertSee('Verified');

        $plain = Artist::factory()->published()->create(['name' => 'Plainname']);
        $this->get('/search?q=Plainname')->assertOk()->assertSee('Plainname')->assertDontSee('Verified');
    }
}
