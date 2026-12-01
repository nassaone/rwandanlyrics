<?php

namespace App\Services;

use App\Http\Controllers\ChartController;
use App\Models\NewsArticle;

class ChartRecap
{
    /** Creates (once per week) a DRAFT article from the real weekly chart. An editor reviews and publishes it. */
    public static function draft(): ?NewsArticle
    {
        $entries = app(ChartController::class)->entries('week', 10);
        if ($entries->count() < 3) {
            return null;
        }

        $slug = strtolower('top-10-lyrics-'.now()->format('o-\WW'));
        if ($existing = NewsArticle::where('slug', $slug)->first()) {
            return $existing;
        }

        $lines = [];
        foreach ($entries as $e) {
            $song = $e['song'];
            $move = match ($e['move']) {
                'new' => 'new on the chart',
                'up' => 'up '.$e['delta'].' '.($e['delta'] === 1 ? 'place' : 'places'),
                'down' => 'down '.$e['delta'].' '.($e['delta'] === 1 ? 'place' : 'places'),
                default => 'same position as last week',
            };
            $lines[] = $e['rank'].'. ['.$song->title.']('.route('songs.show', $song->slug, false).') by '.$song->artists->pluck('name')->join(', ')
                .' - '.number_format($e['views']).' '.($e['views'] === 1 ? 'read' : 'reads').', '.$move;
        }

        $top = $entries->first()['song'];
        $body = "These are the ten lyrics Vocal Vibes Nation readers opened most over the last seven days, ranked by real page views.\n\n"
            .implode("\n", $lines)."\n\n"
            ."<!-- Editor: add two or three sentences about the biggest mover or the new entry before publishing. -->\n\n"
            .'See the live chart any time on the [Vocal Vibes Nation charts page]('.route('charts.index', [], false).').';

        $article = new NewsArticle;
        $article->forceFill([
            'title' => 'Top 10 most read Rwandan lyrics this week ('.now()->format('j F Y').')',
            'slug' => $slug,
            'excerpt' => 'The ten most read lyrics on Vocal Vibes Nation this week, led by '.$top->title.' by '.$top->artists->pluck('name')->join(', ').'.',
            'body' => $body,
            'category' => 'Charts',
            'status' => 'draft',
            'author_name' => config('app.name'),
        ])->save();
        $article->songs()->sync($entries->pluck('song.id')->all());

        return $article;
    }
}
