<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\NewsArticle;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $category = in_array($request->query('category'), NewsArticle::CATEGORIES, true) ? $request->query('category') : null;
        $query = NewsArticle::published()->latest('news_articles.published_at');
        if ($category) {
            $query->where('news_articles.category', $category);
        }
        $articles = $query->paginate(12)->withQueryString();

        return view('news.index', compact('articles', 'category'));
    }

    public function show(Request $request, string $slug): View
    {
        $article = NewsArticle::with(['artists.image', 'songs.artists', 'songs.cover', 'songs.album.cover'])->where('slug', $slug)->firstOrFail();
        $preview = ! $article->isLive();
        abort_if($preview && ! ($request->user()?->atLeast(Role::Editor)), 404);

        $songs = $article->songs->filter(fn ($s) => \App\Models\Song::publiclyVisible()->whereKey($s->id)->exists());
        $artists = $article->artists->filter(fn ($a) => $a->status?->value === 'published' || $a->status === 'published');
        $more = NewsArticle::published()->whereKeyNot($article->id)->latest('published_at')->limit(3)->get();

        return view('news.show', compact('article', 'songs', 'artists', 'more', 'preview'));
    }

    public function feed(): Response
    {
        $items = '';
        foreach (NewsArticle::published()->where('noindex', false)->latest('published_at')->limit(20)->get() as $a) {
            $items .= '<item><title>'.e($a->title).'</title><link>'.e(route('news.show', $a->slug)).'</link>'
                .'<guid isPermaLink="true">'.e(route('news.show', $a->slug)).'</guid>'
                .'<pubDate>'.$a->published_at->toRssString().'</pubDate>'
                .'<category>'.e($a->category).'</category>'
                .'<description>'.e($a->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($a->body), 280)).'</description></item>';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel>'
            .'<title>'.e(config('app.name')).' News</title><link>'.e(route('news.index')).'</link>'
            .'<description>Music news from Rwanda and East Africa.</description><language>en</language>'.$items.'</channel></rss>';

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
