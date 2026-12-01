<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\NewsArticle;
use App\Models\Song;
use App\Services\ChartRecap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(): View
    {
        $articles = NewsArticle::latest('id')->paginate(30);

        return view('admin.news.index', compact('articles'));
    }

    public function create(): View
    {
        return view('admin.news.form', ['article' => (new NewsArticle)->forceFill(['category' => 'New releases', 'status' => 'draft']), 'artistNames' => '', 'songNames' => '']);
    }

    public function edit(NewsArticle $news): View
    {
        return view('admin.news.form', [
            'article' => $news,
            'artistNames' => $news->artists->pluck('name')->join(', '),
            'songNames' => $news->songs->pluck('title')->join(', '),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $article = new NewsArticle;
        $article->forceFill($this->attributes($request, $data, null) + ['slug' => $this->uniqueSlug(($data['slug'] ?? null) ?: $data['title'])])->save();
        $this->relations($article, $data);
        Cache::forget('home.news');

        return redirect()->route('admin.news.edit', $article)->with('status', 'Article saved.');
    }

    public function update(Request $request, NewsArticle $news): RedirectResponse
    {
        $data = $this->validated($request);
        $news->forceFill($this->attributes($request, $data, $news))->save();
        $this->relations($news, $data);
        Cache::forget('home.news');

        return redirect()->route('admin.news.edit', $news)->with('status', 'Article updated.');
    }

    public function destroy(NewsArticle $news): RedirectResponse
    {
        $this->deleteCover($news);
        $news->artists()->detach();
        $news->songs()->detach();
        $news->delete();
        Cache::forget('home.news');

        return redirect()->route('admin.news.index')->with('status', 'Article deleted.');
    }

    /** Images dropped or uploaded inside the visual editor. Returns the format the editor expects. */
    public function uploadImage(Request $request): \Illuminate\Http\JsonResponse
    {
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'error' => 1, 'message' => $v->errors()->first()], 422);
        }

        $urls = [];
        foreach ($request->file('files') as $file) {
            $name = Str::random(24).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move(public_path('uploads/news-inline'), $name);
            $urls[] = '/uploads/news-inline/'.$name;
        }

        return response()->json(['success' => true, 'error' => 0, 'files' => $urls, 'baseurl' => '', 'message' => '']);
    }

    public function chartRecap(): RedirectResponse
    {
        $a = ChartRecap::draft();

        return $a
            ? redirect()->route('admin.news.edit', $a)->with('status', 'Chart recap draft is ready. Add a few sentences, then publish.')
            : back()->with('status', 'Not enough real chart data yet (needs at least 3 songs with views this week).');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9-]*$/'],
            'excerpt' => ['nullable', 'string', 'max:320'],
            'body' => ['required', 'string', 'min:50'],
            'category' => ['required', 'in:'.implode(',', NewsArticle::CATEGORIES)],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'cover_alt' => ['nullable', 'string', 'max:200'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'noindex' => ['nullable', 'boolean'],
            'artist_names' => ['nullable', 'string', 'max:1000'],
            'song_names' => ['nullable', 'string', 'max:2000'],
        ], ['body.min' => 'Write at least a short article (50 characters).']);
    }

    private function attributes(Request $request, array $data, ?NewsArticle $existing): array
    {
        $publishedAt = filled($data['published_at'] ?? null) ? Carbon::parse($data['published_at'], 'Africa/Kigali')->setTimezone(config('app.timezone')) : $existing?->published_at;
        if ($data['status'] === 'published' && ! $publishedAt) {
            $publishedAt = now();
        }

        $attrs = [
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'],
            'category' => $data['category'],
            'status' => $data['status'],
            'published_at' => $publishedAt,
            'author_name' => trim((string) ($data['author_name'] ?? '')) ?: ($request->user()->name ?? config('app.name')),
            'author_id' => $existing?->author_id ?? $request->user()->id,
            'cover_alt' => $data['cover_alt'] ?? null,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'noindex' => (bool) ($data['noindex'] ?? false),
        ];

        if ($request->hasFile('cover')) {
            if ($existing) {
                $this->deleteCover($existing);
            }
            $file = $request->file('cover');
            $name = Str::random(24).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move(public_path('uploads/news'), $name);
            $attrs['cover_path'] = 'uploads/news/'.$name;
        }

        return $attrs;
    }

    private function relations(NewsArticle $article, array $data): void
    {
        $split = fn (?string $s) => collect(explode(',', (string) $s))->map(fn ($v) => trim($v))->filter()->unique()->values()->all();

        $a = $split($data['artist_names'] ?? '');
        $article->artists()->sync($a ? Artist::published()->where(fn ($q) => $q->whereIn('artists.slug', $a)->orWhereIn('artists.name', $a))->pluck('artists.id')->all() : []);

        $s = $split($data['song_names'] ?? '');
        $article->songs()->sync($s ? Song::publiclyVisible()->where(fn ($q) => $q->whereIn('songs.slug', $s)->orWhereIn('songs.title', $s))->pluck('songs.id')->all() : []);
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'article';
        $slug = $base;
        for ($i = 2; NewsArticle::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private function deleteCover(NewsArticle $article): void
    {
        if ($article->cover_path && str_starts_with($article->cover_path, 'uploads/news/')) {
            @unlink(public_path($article->cover_path));
        }
    }
}
