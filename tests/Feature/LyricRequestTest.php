<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\Lyric;
use App\Models\LyricRequest;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LyricRequestTest extends TestCase
{
    use RefreshDatabase;

    private function song(string $title, bool $lyrics = false): Song
    {
        $artist = Artist::factory()->published()->create(['name' => $title.' Artist']);
        $song = Song::factory()->published()->create(['title' => $title]);
        $song->artists()->attach($artist->id, ['role' => 'primary', 'position' => 0]);
        if ($lyrics) {
            Lyric::factory()->for($song)->create();
        }

        return $song;
    }

    public function test_the_button_shows_only_when_a_song_has_no_lyrics(): void
    {
        $without = $this->song('No Words');
        $with = $this->song('Has Words', true);

        $this->get(route('songs.show', $without->slug))->assertOk()->assertSee('Request these lyrics');
        $this->get(route('songs.show', $with->slug))->assertOk()->assertDontSee('Request these lyrics');
    }

    public function test_each_visitor_counts_once_and_other_visitors_add_up(): void
    {
        $song = $this->song('Wanted Song');

        $this->post(route('lyrics.request.song', $song->slug))->assertRedirect();
        $this->post(route('lyrics.request.song', $song->slug))->assertSessionHas('lyric_request', 'You already asked for these lyrics. Thank you.');
        $this->assertSame(1, LyricRequest::where('song_id', $song->id)->count());

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->post(route('lyrics.request.song', $song->slug));
        $this->assertSame(2, LyricRequest::where('song_id', $song->id)->count());
        $this->get(route('songs.show', $song->slug))->assertSee('2 people have asked');
    }

    public function test_hidden_or_unknown_songs_cannot_be_requested(): void
    {
        $draft = Song::factory()->create();
        $this->post(route('lyrics.request.song', $draft->slug))->assertNotFound();
        $this->post(route('lyrics.request.song', 'does-not-exist'))->assertNotFound();
    }

    public function test_a_song_that_already_has_lyrics_is_not_counted(): void
    {
        $song = $this->song('Done Song', true);
        $this->post(route('lyrics.request.song', $song->slug));
        $this->assertSame(0, LyricRequest::count());
    }

    public function test_requesting_a_song_that_is_not_on_the_site(): void
    {
        $this->get(route('lyrics.request'))->assertOk()->assertSee('Request a lyric');
        $this->post(route('lyrics.request.store'), ['title' => 'Missing Hit', 'artist_name' => 'Some Star', 'link' => 'https://youtube.com/watch?v=abc'])
            ->assertSessionHas('lyric_request');
        $this->assertSame('Missing Hit', LyricRequest::whereNull('song_id')->firstOrFail()->title);

        $this->post(route('lyrics.request.store'), ['title' => '', 'artist_name' => ''])->assertSessionHasErrors(['title', 'artist_name']);
        $this->post(route('lyrics.request.store'), ['title' => 'Bot', 'artist_name' => 'Bot', 'company' => 'spam'])->assertSessionHas('lyric_request');
        $this->assertSame(1, LyricRequest::count());
    }

    public function test_editors_see_the_most_requested_songs_and_others_do_not(): void
    {
        $song = $this->song('Top Wanted');
        foreach (['10.0.0.1', '10.0.0.2', '10.0.0.3'] as $ip) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->post(route('lyrics.request.song', $song->slug));
        }

        $this->actingAs(User::factory()->role(Role::Editor)->create())->get(route('admin.lyric-requests.index'))
            ->assertOk()->assertSee('Top Wanted')->assertSee('3 requests');
        $this->actingAs(User::factory()->create())->get(route('admin.lyric-requests.index'))->assertForbidden();
    }

    public function test_the_header_plus_menu_is_on_public_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('Quick actions')->assertSee('Request a lyric')->assertSee('Claim your artist profile');
        $this->actingAs(User::factory()->role(Role::Editor)->create())->get('/')->assertSee('New song');
    }
}
