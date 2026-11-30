<?php

namespace App\Http\Controllers;

use App\Models\Song;
use App\Models\SongMeaning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MeaningController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $song = Song::publiclyVisible()->with('artists')->where('slug', $slug)->firstOrFail();
        $request->validate(
            ['body' => ['required', 'string', 'min:20', 'max:2000']],
            ['body.min' => 'Please write at least a sentence or two (20 characters).', 'body.max' => 'Please keep it under 2000 characters.']
        );

        $user = $request->user();
        // A verified artist explaining their own song is published straight away and marked as the artist.
        $byArtist = $song->artists->contains(fn ($a) => $a->claimed_by !== null && (int) $a->claimed_by === (int) $user->id);

        $meaning = SongMeaning::where('song_id', $song->id)->where('user_id', $user->id)->first() ?? new SongMeaning;
        $meaning->forceFill([
            'song_id' => $song->id, 'user_id' => $user->id, 'body' => trim($request->input('body')),
            'by_artist' => $byArtist, 'status' => $byArtist ? 'approved' : 'pending',
        ])->save();

        return redirect()->to(route('songs.show', $song->slug).'#meaning')->with('meaning_status', $byArtist
            ? 'Your explanation is live. Thank you.'
            : 'Thank you. An editor will review your meaning before it appears.');
    }
}
