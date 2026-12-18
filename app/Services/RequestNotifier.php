<?php

namespace App\Services;

use App\Models\LyricRequest;
use App\Models\Song;

/** When a song gets lyrics, its requests are marked as answered. Visitors are told by the banner on their own phone. */
class RequestNotifier
{
    public static function fulfil(int $songId): void
    {
        $song = Song::publiclyVisible()->find($songId);
        if (! $song || ! $song->currentLyric()->exists()) {
            return;
        }

        LyricRequest::where('song_id', $songId)->whereNull('fulfilled_at')->update(['fulfilled_at' => now()]);
    }
}
