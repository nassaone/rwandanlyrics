<?php

namespace Tests\Feature;

use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LyricsAzTest extends TestCase
{
    use RefreshDatabase;

    private function song(string $title, string $slug): Song
    {
        return Song::forceCreate(['title' => $title, 'slug' => $slug, 'status' => 'published', 'published_at' => now()->subDay(), 'rights_status' => 'authorized', 'verification_status' => 'unverified']);
    }

    public function test_letter_pages_list_songs_by_first_letter(): void
    {
        $this->song('Alpha', 'alpha');
        $this->song('Beta', 'beta');
        $this->song('7 Days', 'seven-days');

        $this->get(route('lyrics.az', 'a'))->assertOk()->assertSee('Alpha')->assertDontSeeOutsideDiscover('Beta');
        $this->get(route('lyrics.az', 'b'))->assertOk()->assertSee('Beta')->assertDontSeeOutsideDiscover('Alpha');
        $this->get(route('lyrics.az', 'other'))->assertOk()->assertSee('7 Days');
        $this->get(route('lyrics.az'))->assertOk()->assertSee('Alpha');
    }

    public function test_it_is_in_the_sitemap(): void
    {
        $this->get('/sitemaps/pages-1.xml')->assertOk()->assertSee('/lyrics/a-z', false);
    }
}
