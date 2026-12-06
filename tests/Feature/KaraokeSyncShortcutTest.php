<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaraokeSyncShortcutTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_link_opens_the_sync_tool_for_editors(): void
    {
        $song = Song::forceCreate(['title' => 'Okay', 'slug' => 'okay', 'status' => 'published', 'published_at' => now()->subDay(), 'rights_status' => 'authorized', 'verification_status' => 'unverified', 'youtube_id' => 'dQw4w9WgXcQ']);
        $this->actingAs(User::factory()->role(Role::Editor)->create());

        $this->get('/admin/songs/sync/okay')->assertRedirect(route('admin.songs.sync', $song->id));
        $this->get(route('admin.songs.sync', $song->id))->assertOk()->assertSee('Sync lyrics: Okay');
    }
}
