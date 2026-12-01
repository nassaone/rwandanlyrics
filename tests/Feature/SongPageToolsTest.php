<?php

namespace Tests\Feature;

use App\Models\Song;
use App\Models\SongComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SongPageToolsTest extends TestCase
{
    use RefreshDatabase;

    private function song(string $title, string $slug, array $over = []): Song
    {
        return Song::forceCreate($over + ['title' => $title, 'slug' => $slug, 'status' => 'published', 'published_at' => now()->subDay(), 'rights_status' => 'authorized', 'verification_status' => 'unverified']);
    }

    public function test_song_page_has_save_button_comments_link_and_video_box(): void
    {
        $song = $this->song('Okay', 'okay', ['youtube_id' => 'dQw4w9WgXcQ']);
        SongComment::query()->forceCreate(['song_id' => $song->id, 'name' => 'A', 'body' => 'Nice one', 'status' => 'visible', 'fingerprint' => 'x']);

        $this->get(route('songs.show', 'okay'))->assertOk()
            ->assertSee('data-favorite', false)
            ->assertSee('href="#comments"', false)
            ->assertSee('Watch on YouTube')
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('data-lyrics-toolbar', false);
    }

    public function test_saved_songs_page_and_list_only_show_public_songs_in_order(): void
    {
        $this->song('First', 'first');
        $this->song('Second', 'second');
        $this->song('Hidden', 'hidden', ['status' => 'draft']);

        $this->get(route('favorites.index'))->assertOk()->assertSee('Saved songs')->assertSee('noindex', false);
        $this->get(route('favorites.songs', ['slugs' => 'second,hidden,nope,first']))->assertOk()
            ->assertSeeInOrder(['Second', 'First'])->assertDontSee('Hidden');
        $this->get(route('favorites.songs'))->assertOk()->assertSee('No saved songs found');
    }
}
