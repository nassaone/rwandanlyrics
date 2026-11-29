<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GenreMergeTest extends TestCase
{
    use RefreshDatabase;

    public function test_merging_moves_songs_and_artists_without_duplicates_and_redirects_the_old_page(): void
    {
        $old = Genre::factory()->create(['name' => 'Afro-Pop']);
        $keep = Genre::factory()->create(['name' => 'Afropop']);
        [$s1, $s2, $s3] = Song::factory()->published()->count(3)->create();
        $old->songs()->attach([$s1->id, $s2->id]);
        $keep->songs()->attach([$s2->id, $s3->id]);
        [$a1, $a2] = Artist::factory()->published()->count(2)->create();
        $old->artists()->attach([$a1->id, $a2->id]);
        $keep->artists()->attach([$a2->id]);
        $oldSlug = $old->slug;

        $admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($admin)->post(route('admin.genres.merge'), ['source_id' => $old->id, 'target_id' => $keep->id])
            ->assertRedirect(route('admin.genres.index'))->assertSessionHasNoErrors();

        $this->assertNull(Genre::find($old->id));
        $this->assertEqualsCanonicalizing([$s1->id, $s2->id, $s3->id], $keep->songs()->pluck('songs.id')->all());
        $this->assertEqualsCanonicalizing([$a1->id, $a2->id], $keep->artists()->pluck('artists.id')->all());
        $this->assertSame(0, DB::table('genre_song')->where('genre_id', $old->id)->count());

        auth()->logout();
        $this->get('/genres/'.$oldSlug)->assertStatus(301);
    }

    public function test_a_genre_cannot_be_merged_into_itself(): void
    {
        $genre = Genre::factory()->create(['name' => 'Gospel']);
        $this->actingAs(User::factory()->role(Role::Admin)->create())
            ->post(route('admin.genres.merge'), ['source_id' => $genre->id, 'target_id' => $genre->id])
            ->assertSessionHasErrors('target_id');
        $this->assertNotNull(Genre::find($genre->id));
    }

    public function test_the_admin_page_suggests_likely_duplicates(): void
    {
        Genre::factory()->create(['name' => 'Afrobeat']);
        Genre::factory()->create(['name' => 'Afrobeats']);
        Genre::factory()->create(['name' => 'Gospel']);

        $this->actingAs(User::factory()->role(Role::Admin)->create())->get(route('admin.genres.index'))
            ->assertOk()->assertSee('Possible duplicates')->assertSee('Afrobeat (0) / Afrobeats (0)');
    }
}
