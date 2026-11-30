<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\Song;
use App\Models\SongComment;
use App\Models\SongMeaning;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommentsMeaningChartTest extends TestCase
{
    use RefreshDatabase;

    private function song(string $slug = 'my-song', string $title = 'My Song'): Song
    {
        $artist = Artist::forceCreate(['name' => 'Lead '.$slug, 'slug' => 'lead-'.$slug, 'status' => 'published', 'published_at' => now()->subDay(), 'verification_status' => 'unverified']);
        $song = Song::forceCreate(['title' => $title, 'slug' => $slug, 'status' => 'published', 'published_at' => now()->subDay(), 'rights_status' => 'authorized', 'verification_status' => 'unverified']);
        $song->artists()->attach($artist->id, ['role' => 'primary']);

        return $song;
    }

    private function post_comment(Song $song, array $over = [])
    {
        return $this->post(route('comments.store', $song->slug), $over + ['name' => 'Eric', 'body' => 'Great song, thank you', 't' => now()->subSeconds(30)->timestamp]);
    }

    public function test_anyone_can_comment_and_it_shows(): void
    {
        $song = $this->song();
        $this->post_comment($song)->assertRedirect();
        $this->assertSame(1, SongComment::count());
        $this->get(route('songs.show', $song->slug))->assertOk()->assertSee('Great song, thank you')->assertSee('Eric');
    }

    public function test_links_bots_and_instant_posts_are_rejected(): void
    {
        $song = $this->song();
        $this->post_comment($song, ['body' => 'visit www.spam.com now'])->assertSessionHasErrors('body');
        $this->post_comment($song, ['company' => 'bot']);
        $this->post_comment($song, ['t' => now()->timestamp]);
        $this->assertSame(0, SongComment::count());
    }

    public function test_three_different_reports_hide_a_comment(): void
    {
        $song = $this->song();
        $this->post_comment($song);
        $comment = SongComment::first();
        foreach ([1, 2, 3] as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])->post(route('comments.report', $comment))->assertRedirect();
        }
        $this->assertSame('hidden', $comment->fresh()->status);
        $this->get(route('songs.show', $song->slug))->assertDontSee('Great song, thank you');
    }

    public function test_approval_mode_holds_comments(): void
    {
        config(['comments.require_approval' => true]);
        $song = $this->song();
        $this->post_comment($song);
        $this->get(route('songs.show', $song->slug))->assertDontSee('Great song, thank you');

        $editor = User::factory()->role(Role::Editor)->create();
        $this->actingAs($editor)->post(route('admin.comments.approve', SongComment::first()))->assertRedirect();
        $this->get(route('songs.show', $song->slug))->assertSee('Great song, thank you');
    }

    public function test_meaning_needs_login_and_editor_approval(): void
    {
        $song = $this->song();
        $body = 'It is about leaving home and finding your voice in the city.';

        $this->post(route('meanings.store', $song->slug), ['body' => $body])->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->post(route('meanings.store', $song->slug), ['body' => $body])->assertRedirect();
        $this->get(route('songs.show', $song->slug))->assertDontSee($body);

        $editor = User::factory()->role(Role::Editor)->create();
        $this->actingAs($editor)->post(route('admin.meanings.approve', SongMeaning::first()))->assertRedirect();
        $this->get(route('songs.show', $song->slug))->assertSee($body);
    }

    public function test_chart_ranks_by_real_views(): void
    {
        $a = $this->song('song-a', 'Song A');
        $b = $this->song('song-b', 'Song B');
        DB::table('daily_views')->insert([
            ['type' => 'song', 'item_id' => $b->id, 'viewed_on' => now()->toDateString(), 'views' => 3],
            ['type' => 'song', 'item_id' => $a->id, 'viewed_on' => now()->toDateString(), 'views' => 9],
        ]);
        $this->get(route('charts.index'))->assertOk()->assertSeeInOrder(['Song A', 'Song B']);
    }

    public function test_empty_chart_is_honest(): void
    {
        $this->get(route('charts.index'))->assertOk()->assertSee('No chart yet');
    }
}
