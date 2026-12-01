<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\NewsArticle;
use App\Models\Song;
use App\Models\User;
use App\Services\ChartRecap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    private function article(array $over = []): NewsArticle
    {
        $a = new NewsArticle;
        $a->forceFill($over + [
            'title' => 'Big Release', 'slug' => 'big-release', 'excerpt' => 'A new single drops.',
            'body' => "A long enough article body about a brand new single. **Bold** text and [a link](/songs/x).\n\n<script>alert(1)</script>",
            'category' => 'New releases', 'status' => 'published', 'published_at' => now()->subHour(), 'author_name' => 'Nassa',
        ])->save();

        return $a;
    }

    public function test_published_article_is_public_with_structured_data(): void
    {
        $this->article();
        $this->get(route('news.index'))->assertOk()->assertSee('Big Release');
        $this->get(route('news.show', 'big-release'))->assertOk()
            ->assertSee('NewsArticle', false)->assertSee('Bold')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_drafts_and_scheduled_articles_are_hidden_from_the_public(): void
    {
        $this->article(['slug' => 'draft', 'title' => 'Draft one', 'status' => 'draft']);
        $this->article(['slug' => 'later', 'title' => 'Later one', 'published_at' => now()->addDay()]);
        $this->get(route('news.show', 'draft'))->assertNotFound();
        $this->get(route('news.show', 'later'))->assertNotFound();
        $this->get(route('news.index'))->assertDontSee('Draft one')->assertDontSee('Later one');

        $editor = User::factory()->role(Role::Editor)->create();
        $this->actingAs($editor)->get(route('news.show', 'draft'))->assertOk()->assertSee('Preview');
    }

    public function test_slugs_with_capital_letters_still_open(): void
    {
        $this->article(['slug' => 'top-10-lyrics-2026-W49', 'title' => 'Weekly recap']);
        $this->get('/news/top-10-lyrics-2026-W49')->assertOk()->assertSee('Weekly recap');
    }

    public function test_editor_can_open_the_article_forms(): void
    {
        $editor = User::factory()->role(Role::Editor)->create();
        $this->actingAs($editor)->get(route('admin.news.index'))->assertOk();
        $this->actingAs($editor)->get(route('admin.news.create'))->assertOk()->assertSee('New article');
        $a = $this->article();
        $this->actingAs($editor)->get(route('admin.news.edit', $a))->assertOk()->assertSee('Big Release');
    }

    public function test_editor_can_create_an_article(): void
    {
        $editor = User::factory()->role(Role::Editor)->create();
        $this->actingAs($editor)->post(route('admin.news.store'), [
            'title' => 'My First Story', 'body' => str_repeat('Rwandan music is growing fast. ', 5),
            'category' => 'Interviews', 'status' => 'published',
        ])->assertRedirect();
        $a = NewsArticle::first();
        $this->assertSame('my-first-story', $a->slug);
        $this->assertTrue($a->isLive());
        $this->get(route('news.show', 'my-first-story'))->assertOk()->assertSee('My First Story');
    }

    public function test_feed_and_sitemap_include_published_articles(): void
    {
        $this->article();
        $this->get(route('news.feed'))->assertOk()->assertSee('Big Release', false);
        $this->get('/sitemap.xml')->assertSee('news-1.xml', false);
        $this->get('/sitemaps/news-1.xml')->assertOk()->assertSee('/news/big-release', false);
    }

    public function test_chart_recap_draft_uses_real_views_only(): void
    {
        $this->assertNull(ChartRecap::draft());

        foreach (['One' => 9, 'Two' => 5, 'Three' => 2] as $title => $views) {
            $s = Song::forceCreate(['title' => $title, 'slug' => strtolower($title), 'status' => 'published', 'published_at' => now()->subDay(), 'rights_status' => 'authorized', 'verification_status' => 'unverified']);
            DB::table('daily_views')->insert(['type' => 'song', 'item_id' => $s->id, 'viewed_on' => now()->toDateString(), 'views' => $views]);
        }
        \Illuminate\Support\Facades\Cache::flush();
        $draft = ChartRecap::draft();
        $this->assertSame('draft', $draft->status);
        $this->assertStringContainsString('9 reads', $draft->body);
        $this->assertSame($draft->id, ChartRecap::draft()->id);
        $this->get(route('news.show', $draft->slug))->assertNotFound();
    }
}
