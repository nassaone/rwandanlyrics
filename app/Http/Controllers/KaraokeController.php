<?php

namespace App\Http\Controllers;

use App\Models\Song;
use App\Support\KaraokeLines;
use Illuminate\View\View;

class KaraokeController extends Controller
{
    public function show(string $slug): View
    {
        $song = Song::publiclyVisible()->with('artists')->where('songs.slug', $slug)->firstOrFail();
        $lines = KaraokeLines::decode($song->lyrics_sync);
        abort_if(! $song->youtube_id || count($lines) < 3, 404);

        return view('songs.karaoke', [
            'song' => $song,
            'lines' => $lines,
            'artistNames' => $song->artists->pluck('name')->join(', '),
        ]);
    }
}
