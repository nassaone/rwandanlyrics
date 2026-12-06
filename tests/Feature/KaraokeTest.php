<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KaraokeTest extends TestCase
{
    use RefreshDatabase;

    private function song(array $over = []): Song
    {
        return Song::forceCreate($over + ['title' => 'Okay', 'slug' => 'okay', 'status' => 'published', 'published_at' => now()->subDay(), 'rights_status' => 'authorized', 'verification_status' => 'unverified', 'youtube_id' => 'dQw4w9WgXcQ']);
    }

    private function sync(Song $song): void
    {
        DB::table('songs')->where('id', $song->id)->update(['lyrics_sync' => json_encode(['v' => 1, 'lines' => [['t' => 1.0, 'x' => 'One'], ['t' => 3.5, 'x' => 'Two'], ['t' => 6, 'x' => 'Three']]])]);
    }

    public function test_karaoke_needs_timing_and_shows_when_synced(): void
    {
        $song = $this->song();
        $this->get(route('songs.karaoke', 'okay'))->assertNotFound();
        $this->get(route('songs.show', 'okay'))->assertOk()->assertDontSee('data-karaoke-link', false);

        $this->sync($song);
        $this->get(route('songs.karaoke', 'okay'))->assertOk()->assertSee('Two')->assertSee('dQw4w9WgXcQ', false)->assertSee('noindex', false);
        $this->get(route('songs.show', 'okay'))->assertOk()->assertSee('data-karaoke-link', false);
    }

    public function test_hidden_song_has_no_karaoke(): void
    {
        $song = $this->song(['status' => 'draft']);
        $this->sync($song);
        $this->get(route('songs.karaoke', 'okay'))->assertNotFound();
    }

    public function test_sync_tool_is_for_editors_and_saves_times(): void
    {
        $song = $this->song();
        $this->assertContains($this->get(route('admin.songs.sync', $song->id))->getStatusCode(), [302, 401, 403, 404]);

        $this->actingAs(User::factory()->role(Role::Editor)->create());
        $this->get(route('admin.songs.sync', $song->id))->assertOk();

        $lines = [['t' => 1.2, 'x' => 'One'], ['t' => 3.4, 'x' => 'Two'], ['t' => 5.6, 'x' => 'Three']];
        $this->postJson(route('admin.songs.sync.save', $song->id), ['lines' => $lines])->assertOk()->assertJson(['count' => 3]);
        $this->assertNotEmpty(DB::table('songs')->where('id', $song->id)->value('lyrics_sync'));

        $this->postJson(route('admin.songs.sync.save', $song->id), ['lines' => [['t' => 5, 'x' => 'A'], ['t' => 2, 'x' => 'B'], ['t' => 9, 'x' => 'C']]])->assertStatus(422);
        $this->postJson(route('admin.songs.sync.save', $song->id), ['lines' => []])->assertOk();
        $this->assertNull(DB::table('songs')->where('id', $song->id)->value('lyrics_sync'));
    }
}
