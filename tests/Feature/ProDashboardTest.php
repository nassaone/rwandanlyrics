<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\ArtistClaim;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $name = 'Meddy'): array
    {
        $user = User::factory()->create();
        $artist = Artist::factory()->published()->create(['name' => $name]);
        $artist->forceFill(['claimed_by' => $user->id])->save();

        return [$user, $artist];
    }

    public function test_people_without_a_claimed_artist_are_sent_to_the_claim_form(): void
    {
        $this->get(route('pro.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('pro.dashboard'))->assertRedirect(route('pro.claim'));
    }

    public function test_the_owner_sees_the_dashboard_with_real_view_numbers_and_becomes_a_contributor(): void
    {
        [$user, $artist] = $this->owner();
        $song = Song::factory()->published()->create(['title' => 'Top Hit']);
        $song->artists()->attach($artist->id, ['role' => 'primary', 'position' => 0]);
        DB::table('daily_views')->insert(['type' => 'song', 'item_id' => $song->id, 'viewed_on' => now()->toDateString(), 'views' => 7777]);

        $this->actingAs($user)->get(route('pro.dashboard'))->assertOk()
            ->assertSee('Meddy')->assertSee('7,777')->assertSee('Top Hit');
        $this->assertSame(Role::Contributor, $user->fresh()->role);
    }

    public function test_the_owner_can_edit_the_profile(): void
    {
        [$user, $artist] = $this->owner();

        $this->actingAs($user)->get(route('pro.artist.edit', $artist))->assertOk()->assertSee('Edit Meddy');
        $this->actingAs($user)->put(route('pro.artist.update', $artist), [
            'bio' => 'Singer from Kigali.', 'country_code' => 'rw', 'website' => 'https://meddy.example',
            'social' => ['instagram' => 'https://instagram.com/meddy', 'youtube' => ''],
        ])->assertRedirect(route('pro.dashboard'))->assertSessionHasNoErrors();

        $artist->refresh();
        $this->assertSame('Singer from Kigali.', $artist->bio);
        $this->assertSame('RW', $artist->country_code);
        $this->assertSame(['instagram' => 'https://instagram.com/meddy'], $artist->social_links);
        $this->assertSame('Meddy', $artist->name);
    }

    public function test_the_owner_cannot_change_name_or_status_and_others_cannot_edit(): void
    {
        [$user, $artist] = $this->owner();
        $this->actingAs($user)->put(route('pro.artist.update', $artist), ['name' => 'Hacked', 'status' => 'draft', 'slug' => 'hacked']);
        $artist->refresh();
        $this->assertSame('Meddy', $artist->name);
        $this->assertSame('published', $artist->status->value);

        $this->actingAs(User::factory()->create())->get(route('pro.artist.edit', $artist))->assertForbidden();
        $this->actingAs(User::factory()->create())->put(route('pro.artist.update', $artist), ['bio' => 'x'])->assertForbidden();
    }

    public function test_bad_links_are_refused(): void
    {
        [$user, $artist] = $this->owner();
        $this->actingAs($user)->put(route('pro.artist.update', $artist), ['website' => 'javascript:alert(1)', 'social' => ['instagram' => 'not a url']])
            ->assertSessionHasErrors(['website', 'social.instagram']);
    }

    public function test_the_artist_page_shows_about_links_and_the_verified_badge_only_when_claimed(): void
    {
        [$user, $artist] = $this->owner();
        $artist->forceFill(['bio' => 'Bio text here.', 'social_links' => ['instagram' => 'https://instagram.com/meddy']])->save();
        $plain = Artist::factory()->published()->create(['name' => 'Plain One']);

        $this->get(route('artists.show', $artist->slug))->assertOk()
            ->assertSee('About Meddy')->assertSee('Bio text here.')->assertSee('https://instagram.com/meddy', false)->assertSee('Verified');
        $this->get(route('artists.show', $plain->slug))->assertOk()->assertDontSee('Verified');
    }

    public function test_approving_a_claim_makes_the_user_a_contributor(): void
    {
        $user = User::factory()->create();
        Artist::factory()->published()->create(['name' => 'Meddy']);
        $this->actingAs($user)->post(route('pro.claim.store'), ['artist_name' => 'Meddy', 'role' => 'artist', 'proof_url' => 'https://youtube.com/@m', 'authority' => '1']);

        $this->actingAs(User::factory()->role(Role::Admin)->create())->post(route('admin.claims.approve', ArtistClaim::firstOrFail()));

        $this->assertSame(Role::Contributor, $user->fresh()->role);
    }

    public function test_the_submission_form_opens_for_an_artist(): void
    {
        $user = User::factory()->role(Role::Contributor)->create();
        $this->actingAs($user)->get(route('contribute.create', ['artist' => 'Meddy']))->assertOk();
    }
}
