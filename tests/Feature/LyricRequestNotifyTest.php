<?php

namespace Tests\Feature;

use App\Models\Lyric;
use App\Models\LyricRequest;
use App\Models\Song;
use App\Services\RequestNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LyricRequestNotifyTest extends TestCase
{
    use RefreshDatabase;

    public function test_requested_song_shows_up_as_ready_once_lyrics_are_added(): void
    {
        $song = Song::forceCreate(['title' => 'Okay', 'slug' => 'okay', 'status' => 'published', 'published_at' => now()->subDay(), 'rights_status' => 'authorized', 'verification_status' => 'unverified']);

        $this->post(route('lyrics.request.song', 'okay'))->assertRedirect();
        $this->assertDatabaseHas('lyric_requests', ['song_id' => $song->id]);
        $this->getJson(route('lyrics.request.ready', ['slugs' => 'okay']))->assertExactJson([]);

        Lyric::query()->forceCreate(['song_id' => $song->id, 'body' => "One\nTwo", 'is_current' => true, 'revision_number' => 1]);
        RequestNotifier::fulfil($song->id);

        $this->assertNotNull(LyricRequest::where('song_id', $song->id)->first()->fulfilled_at);
        $this->getJson(route('lyrics.request.ready', ['slugs' => 'okay,missing']))->assertJsonFragment(['slug' => 'okay']);
        $this->get(route('lyrics.request'))->assertOk()->assertSee('Added because you asked');
    }

    public function test_home_page_has_the_ready_banner(): void
    {
        $this->get('/')->assertOk()->assertSee('vvn:requests', false);
    }
}
