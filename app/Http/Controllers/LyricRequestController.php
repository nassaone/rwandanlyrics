<?php

namespace App\Http\Controllers;

use App\Models\LyricRequest;
use App\Models\Song;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LyricRequestController extends Controller
{
    /** Ask for the lyrics of a song that is on the site but has none. One request per visitor. */
    public function store(Request $request, string $slug): RedirectResponse
    {
        $song = Song::publiclyVisible()->where('slug', $slug)->firstOrFail();

        if ($song->currentLyric()->exists()) {
            return back()->with('lyric_request', 'This song already has lyrics.');
        }

        $fingerprint = $this->fingerprint($request);
        if (LyricRequest::where('song_id', $song->id)->where('fingerprint', $fingerprint)->exists()) {
            return back()->with('lyric_request', 'You already asked for these lyrics. Thank you.');
        }

        (new LyricRequest)->forceFill([
            'song_id' => $song->id, 'fingerprint' => $fingerprint, 'user_id' => $request->user()?->id,
        ])->save();

        return back()->with('lyric_request', 'Thank you. Your request is counted. The more people ask, the sooner we add it.');
    }

    public function create(): View
    {
        return view('lyrics.request');
    }

    /** Ask for a song we do not have yet. */
    public function storeNew(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'artist_name' => ['required', 'string', 'max:200'],
            'link' => ['nullable', 'url:http,https', 'max:255'],
            'company' => ['nullable', 'string'],
        ], ['link.url' => 'Enter a full link starting with https://']);

        // Hidden field: real visitors leave it empty, bots fill it in.
        if (filled($data['company'] ?? null)) {
            return back()->with('lyric_request', 'Thank you. We received your request.');
        }

        (new LyricRequest)->forceFill([
            'title' => $data['title'], 'artist_name' => $data['artist_name'], 'link' => $data['link'] ?? null,
            'fingerprint' => $this->fingerprint($request), 'user_id' => $request->user()?->id,
        ])->save();

        return back()->with('lyric_request', 'Thank you. We received your request and will look for the lyrics.');
    }

    private function fingerprint(Request $request): string
    {
        return hash('sha256', $request->ip().'|'.substr((string) $request->userAgent(), 0, 200).'|'.config('app.key'));
    }
}
