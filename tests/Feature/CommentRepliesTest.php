<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Song;
use App\Models\SongComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentRepliesTest extends TestCase
{
    use RefreshDatabase;

    private function song(): Song
    {
        return Song::forceCreate(['title' => 'Okay', 'slug' => 'okay', 'status' => 'published', 'published_at' => now()->subDay(), 'rights_status' => 'authorized', 'verification_status' => 'unverified']);
    }

    private function comment(Song $song, string $body): SongComment
    {
        $c = (new SongComment)->forceFill(['song_id' => $song->id, 'name' => 'Fan', 'body' => $body, 'status' => 'visible', 'fingerprint' => 'x']);
        $c->save();

        return $c;
    }

    private function staff(): User
    {
        return User::factory()->role(Role::Editor)->create(['name' => 'Nassa One']);
    }

    public function test_staff_reply_is_threaded_and_verified(): void
    {
        $song = $this->song();
        $c = $this->comment($song, 'Love this song');

        $this->actingAs($this->staff())->post(route('comments.reply', $c), ['body' => 'Thanks for listening!'])->assertRedirect();

        $this->assertDatabaseHas('song_comments', ['parent_id' => $c->id, 'is_staff' => 1, 'name' => 'Nassa One']);
        $this->get(route('songs.show', 'okay'))->assertOk()->assertSee('Thanks for listening!')->assertSee('Verified');
    }

    public function test_only_staff_can_reply_or_pin(): void
    {
        $c = $this->comment($this->song(), 'Hello there');

        $this->assertContains($this->post(route('comments.reply', $c), ['body' => 'Hi'])->getStatusCode(), [302, 401, 403]);
        $this->actingAs(User::factory()->create());
        $this->post(route('comments.reply', $c), ['body' => 'Hi'])->assertForbidden();
        $this->post(route('comments.pin', $c))->assertForbidden();
    }

    public function test_pin_toggles_and_pinned_comment_comes_first(): void
    {
        $song = $this->song();
        $older = $this->comment($song, 'Older comment');
        $this->comment($song, 'Newer comment');
        $this->actingAs($this->staff());

        $this->post(route('comments.pin', $older))->assertRedirect();
        $this->assertNotNull($older->fresh()->pinned_at);
        $this->get(route('songs.show', 'okay'))->assertSeeInOrder(['Older comment', 'Newer comment'])->assertSee('Pinned');

        $this->post(route('comments.pin', $older))->assertRedirect();
        $this->assertNull($older->fresh()->pinned_at);
    }

    public function test_staff_top_level_comment_is_verified_and_may_contain_links(): void
    {
        $song = $this->song();
        $this->actingAs($this->staff())->post(route('comments.store', 'okay'), ['body' => 'More at https://example.com/page', 't' => now()->timestamp - 20])->assertRedirect();

        $this->assertDatabaseHas('song_comments', ['song_id' => $song->id, 'name' => 'Nassa One', 'is_staff' => 1, 'status' => 'visible']);
    }

    public function test_staff_controls_are_hidden_from_visitors(): void
    {
        $song = $this->song();
        $this->comment($song, 'Hello there');

        $this->get(route('songs.show', 'okay'))->assertOk()->assertDontSee('data-staff-actions', false);
        $this->actingAs($this->staff())->get(route('songs.show', 'okay'))->assertOk()->assertSee('data-staff-actions', false);
    }
}
