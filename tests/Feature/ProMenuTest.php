<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_for_artists_in_the_menu(): void
    {
        $this->get('/')->assertOk()->assertSee('For artists')->assertDontSee('Artist dashboard');
    }

    public function test_owners_see_the_dashboard_link_and_no_pro_bar(): void
    {
        $user = User::factory()->create();
        Artist::factory()->published()->create()->forceFill(['claimed_by' => $user->id])->save();

        $this->actingAs($user)->get('/')->assertOk()->assertSee('Artist dashboard')->assertDontSee('data-pro-bar', false);
    }

    public function test_other_signed_in_users_do_not_see_the_dashboard_link_but_still_see_the_bar(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertDontSee('Artist dashboard')->assertSee('data-pro-bar', false);
    }

    public function test_admins_get_artist_claims_in_the_admin_menu_and_editors_do_not(): void
    {
        $this->actingAs(User::factory()->role(Role::Admin)->create())->get(route('admin.songs.index'))->assertOk()->assertSee('Artist claims');
        $this->actingAs(User::factory()->role(Role::Editor)->create())->get(route('admin.songs.index'))->assertOk()->assertDontSee('Artist claims');
    }
}
