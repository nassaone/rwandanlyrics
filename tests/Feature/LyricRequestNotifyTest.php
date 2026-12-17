<?php

namespace Tests\Feature;

use App\Mail\LyricsAdded;
use App\Models\Lyric;
use App\Models\LyricRequest;
use App\Models\Song;
use App\Services\RequestNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LyricRequestNotifyTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_with_email_then_lyrics_added_notifies_and_deletes_email(): void
    {
        Mail::fake();
        $song = Song::forceCreate(['title' => 'Okay', 'slug' => 'okay', 'status' => 'published', 'published_at' => now()->subDay(), 'rights_status' => 'authorized', 'verification_status' => 'unverified']);

        $this->post(route('lyrics.request.song', 'okay'), ['email' => 'fan@example.com'])->assertRedirect();
        $this->assertDatabaseHas('lyric_requests', ['song_id' => $song->id, 'email' => 'fan@example.com']);
        $this->getJson(route('lyrics.request.ready', ['slugs' => 'okay']))->assertExactJson([]);

        Lyric::query()->forceCreate(['song_id' => $song->id, 'body' => "One\nTwo", 'is_current' => true, 'revision_number' => 1]);
        RequestNotifier::fulfil($song->id, true);

        Mail::assertSent(LyricsAdded::class, fn ($m) => $m->hasTo('fan@example.com'));
        $row = LyricRequest::where('song_id', $song->id)->first();
        $this->assertNull($row->email);
        $this->assertNotNull($row->notified_at);
        $this->assertNotNull($row->fulfilled_at);

        $this->getJson(route('lyrics.request.ready', ['slugs' => 'okay,missing']))->assertJsonFragment(['slug' => 'okay']);
        $this->get(route('lyrics.request'))->assertOk()->assertSee('Added because you asked');
    }

    public function test_home_page_has_the_ready_banner(): void
    {
        $this->get('/')->assertOk()->assertSee('vvn:requests', false);
    }
}
