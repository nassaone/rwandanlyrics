<?php

namespace Tests\Feature;

use App\Models\Artist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtistSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function schema(Artist $artist): array
    {
        $html = $this->get(route('artists.show', $artist->slug))->assertOk()->getContent();
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
        $this->assertNotEmpty($m, 'JSON-LD block missing');

        return json_decode($m[1], true);
    }

    public function test_bio_website_and_social_links_reach_the_structured_data(): void
    {
        $artist = Artist::factory()->published()->create([
            'name' => 'Schema Star', 'bio' => '<b>Singer</b> from Kigali.', 'website' => 'https://star.example',
            'social_links' => ['instagram' => 'https://instagram.com/star', 'x' => 'javascript:alert(1)'],
        ]);

        $data = $this->schema($artist);

        $this->assertSame('Singer from Kigali.', $data['description']);
        $this->assertSame(['https://star.example', 'https://instagram.com/star'], $data['sameAs']);
    }

    public function test_an_artist_without_details_has_no_empty_fields(): void
    {
        $artist = Artist::factory()->published()->create(['name' => 'Bare Artist', 'bio' => null, 'website' => null, 'social_links' => null]);

        $data = $this->schema($artist);

        $this->assertArrayNotHasKey('description', $data);
        $this->assertArrayNotHasKey('sameAs', $data);
    }
}
