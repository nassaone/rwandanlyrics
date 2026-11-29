<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Enums\Role;
use App\Models\Artist;
use App\Models\ArtistClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtistClaimTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $o = []): array
    {
        return $o + ['artist_name' => 'Meddy', 'role' => 'artist', 'proof_url' => 'https://youtube.com/@meddy', 'message' => 'Hello', 'authority' => '1'];
    }

    public function test_pro_page_renders_and_the_notice_bar_shows_everywhere_but_there(): void
    {
        $this->get('/pro')->assertOk()->assertSee('Vocal Vibes Nation Pro')->assertDontSee('data-pro-bar', false);
        $this->get('/')->assertOk()->assertSee('data-pro-bar', false)->assertSee('Claim your profile');
    }

    public function test_guests_are_sent_to_log_in_to_claim(): void
    {
        $this->get(route('pro.claim'))->assertRedirect(route('login'));
        $this->post(route('pro.claim.store'), $this->data())->assertRedirect(route('login'));
    }

    public function test_a_claim_for_an_existing_artist_is_linked_to_that_artist(): void
    {
        $artist = Artist::factory()->published()->create(['name' => 'Meddy']);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('pro.claim.store'), $this->data(['artist_name' => 'meddy']))->assertRedirect(route('pro.claim'));

        $claim = ArtistClaim::firstOrFail();
        $this->assertSame($artist->id, $claim->artist_id);
        $this->assertSame('pending', $claim->status);
        $this->assertSame($user->id, $claim->user_id);
    }

    public function test_a_claim_needs_a_proof_link_and_the_confirmation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('pro.claim.store'), $this->data(['proof_url' => 'not a link', 'authority' => null]))
            ->assertSessionHasErrors(['proof_url', 'authority']);
        $this->assertSame(0, ArtistClaim::count());
    }

    public function test_an_already_claimed_artist_cannot_be_claimed_again(): void
    {
        $artist = Artist::factory()->published()->create(['name' => 'Meddy']);
        $artist->forceFill(['claimed_by' => User::factory()->create()->id])->save();

        $this->actingAs(User::factory()->create())->post(route('pro.claim.store'), $this->data())->assertSessionHasErrors('artist_name');
        $this->assertSame(0, ArtistClaim::count());
    }

    public function test_an_admin_approving_gives_ownership_and_publishes_the_artist(): void
    {
        $artist = Artist::factory()->create(['name' => 'Meddy', 'status' => PublicationStatus::Draft]);
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('pro.claim.store'), $this->data());
        $claim = ArtistClaim::firstOrFail();

        $admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($admin)->post(route('admin.claims.approve', $claim))->assertSessionHasNoErrors();

        $artist->refresh();
        $this->assertSame($user->id, (int) $artist->claimed_by);
        $this->assertSame(PublicationStatus::Published, $artist->status);
        $this->assertSame('approved', $claim->fresh()->status);
    }

    public function test_approving_a_new_name_creates_the_artist(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('pro.claim.store'), $this->data(['artist_name' => 'Brand New Act']));
        $claim = ArtistClaim::firstOrFail();
        $this->assertNull($claim->artist_id);

        $this->actingAs(User::factory()->role(Role::Admin)->create())->post(route('admin.claims.approve', $claim));

        $artist = Artist::where('name', 'Brand New Act')->firstOrFail();
        $this->assertSame($user->id, (int) $artist->claimed_by);
        $this->assertSame($artist->id, $claim->fresh()->artist_id);
    }

    public function test_rejecting_stores_the_note_and_changes_nothing_else(): void
    {
        $artist = Artist::factory()->published()->create(['name' => 'Meddy']);
        $this->actingAs(User::factory()->create())->post(route('pro.claim.store'), $this->data());
        $claim = ArtistClaim::firstOrFail();

        $this->actingAs(User::factory()->role(Role::Admin)->create())
            ->post(route('admin.claims.reject', $claim), ['review_note' => 'Link is not yours'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $claim->fresh()->status);
        $this->assertSame('Link is not yours', $claim->fresh()->review_note);
        $this->assertNull($artist->fresh()->claimed_by);
    }

    public function test_editors_and_users_cannot_review_claims(): void
    {
        $this->actingAs(User::factory()->create())->post(route('pro.claim.store'), $this->data());
        $claim = ArtistClaim::firstOrFail();

        $this->actingAs(User::factory()->role(Role::Editor)->create())->post(route('admin.claims.approve', $claim))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.claims.index'))->assertForbidden();
        $this->assertSame('pending', $claim->fresh()->status);
    }

    public function test_the_pro_page_is_in_the_sitemap(): void
    {
        $this->get('/sitemaps/pages-1.xml')->assertOk()->assertSee('/pro', false);
    }
}
