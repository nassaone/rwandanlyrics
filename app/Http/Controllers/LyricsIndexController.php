<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\View\View;

/** A to Z directory of every public lyric, as plain crawlable links. */
class LyricsIndexController extends Controller
{
    public function show(?string $letter = null): View
    {
        $first = "upper(substr(songs.title, 1, 1))";
        $counts = Song::publiclyVisible()
            ->selectRaw("case when $first between 'A' and 'Z' then $first else '#' end as l, count(*) as c")
            ->groupBy('l')->pluck('c', 'l');

        $letter = $letter ? strtoupper($letter) : null;
        if ($letter === 'OTHER') {
            $letter = '#';
        }
        if (! $letter) {
            $letter = $counts->except('#')->keys()->sort()->first() ?? '#';
        }

        $query = Song::publiclyVisible()->with('artists')->orderBy('songs.title');
        $letter === '#'
            ? $query->whereRaw("not ($first between 'A' and 'Z')")
            : $query->whereRaw("$first = ?", [$letter]);

        $songs = $query->paginate(100)->withQueryString();

        return view('lyrics.az', compact('songs', 'counts', 'letter'));
    }
}
