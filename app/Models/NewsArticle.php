<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class NewsArticle extends Model
{
    public const CATEGORIES = ['New releases', 'Artist profiles', 'Interviews', 'Song meanings', 'Charts', 'Events', 'Industry'];

    protected $guarded = ['*'];

    protected $casts = ['published_at' => 'datetime', 'noindex' => 'boolean'];

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('news_articles.status', 'published')->where('news_articles.published_at', '<=', now());
    }

    public function artists(): BelongsToMany
    {
        return $this->belongsToMany(Artist::class, 'news_article_artist');
    }

    public function songs(): BelongsToMany
    {
        return $this->belongsToMany(Song::class, 'news_article_song');
    }

    public function isLive(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now());
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? asset($this->cover_path) : null;
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->body)) / 200));
    }

    /** Markdown to safe HTML. Raw HTML is stripped; outside links are nofollow. */
    public function html(): string
    {
        $html = Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return preg_replace_callback('~<a href="(https?://[^"]+)"~', function ($m) use ($host) {
            $h = parse_url(html_entity_decode($m[1]), PHP_URL_HOST);

            return ($h && $host && str_ends_with($h, $host)) ? $m[0] : '<a rel="nofollow noopener" target="_blank" href="'.$m[1].'"';
        }, $html);
    }
}
