<?php

namespace App\Services;

use App\Mail\LyricsAdded;
use App\Models\LyricRequest;
use App\Models\Song;
use Illuminate\Support\Facades\Mail;

/** When a song gets lyrics: mark its requests as answered and email the people who left an address. */
class RequestNotifier
{
    public static function fulfil(int $songId, bool $sendNow = false): void
    {
        $song = Song::publiclyVisible()->find($songId);
        if (! $song || ! $song->currentLyric()->exists()) {
            return;
        }

        LyricRequest::where('song_id', $songId)->whereNull('fulfilled_at')->update(['fulfilled_at' => now()]);

        if (! LyricRequest::where('song_id', $songId)->whereNotNull('email')->whereNull('notified_at')->exists()) {
            return;
        }

        if ($sendNow) {
            static::mail($song);

            return;
        }
        // Send after the page response so saving lyrics never waits on the mail server.
        dispatch(function () use ($songId) {
            $song = Song::with('artists')->find($songId);
            if ($song) {
                RequestNotifier::mail($song);
            }
        })->afterResponse();
    }

    /** Sends one email per waiting address, then deletes the address. A failed send keeps it for a retry. */
    public static function mail(Song $song): int
    {
        $song->loadMissing('artists');
        $artist = $song->artists->pluck('name')->join(', ');
        $url = route('songs.show', $song->slug);
        $sent = 0;

        LyricRequest::where('song_id', $song->id)->whereNotNull('email')->whereNull('notified_at')->get()
            ->each(function ($request) use ($song, $artist, $url, &$sent) {
                try {
                    Mail::to($request->email)->send(new LyricsAdded($song->title, $artist, $url));
                    $request->forceFill(['notified_at' => now(), 'email' => null])->save();
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);
                }
            });

        return $sent;
    }
}
