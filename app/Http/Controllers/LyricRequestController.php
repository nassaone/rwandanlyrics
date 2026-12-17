<?php

namespace App\Http\Controllers;

use App\Models\LyricRequest;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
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
        $email = filter_var(trim((string) $request->input('email')), FILTER_VALIDATE_EMAIL) ?: null;
        $existing = LyricRequest::where('song_id', $song->id)->where('fingerprint', $fingerprint)->first();
        if ($existing) {
            if ($email && ! $existing->email) {
                $existing->forceFill(['email' => $email])->save();

                return back()->with('lyric_request', 'You already asked. We will also email you when these lyrics are added.');
            }

            return back()->with('lyric_request', 'You already asked for these lyrics. Thank you.');
        }

        (new LyricRequest)->forceFill([
            'song_id' => $song->id, 'fingerprint' => $fingerprint, 'user_id' => $request->user()?->id, 'email' => $email,
        ])->save();

        return back()->with('lyric_request', $email
            ? 'Thank you. We will email you when these lyrics are added.'
            : 'Thank you. Your request is counted. The more people ask, the sooner we add it.');
    }

    public function create(): View
    {
        $ids = LyricRequest::whereNotNull('song_id')->whereNotNull('fulfilled_at')->latest('fulfilled_at')->limit(60)->pluck('song_id')->unique()->take(8)->values();
        $found = $ids->isEmpty() ? collect() : Song::publiclyVisible()->with(['artists', 'cover', 'album.cover'])->whereIn('songs.id', $ids)->get()->keyBy('id');
        $recent = $ids->map(fn ($id) => $found[$id] ?? null)->filter()->values();

        return view('lyrics.request', compact('recent'));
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

    /** Which of the songs this browser asked for now have lyrics. The browser remembers the slugs, not us. */
    public function ready(Request $request): JsonResponse
    {
        $slugs = collect(explode(',', (string) $request->query('slugs')))->map(fn ($s) => trim($s))
            ->filter(fn ($s) => preg_match('/^[A-Za-z0-9-]{1,200}$/', $s))->unique()->take(50)->values();
        if ($slugs->isEmpty()) {
            return response()->json([]);
        }

        $songs = Song::publiclyVisible()->with('artists')->whereIn('songs.slug', $slugs)->whereHas('currentLyric')->get();

        return response()->json($songs->map(fn ($s) => [
            'slug' => $s->slug,
            'title' => $s->title,
            'artist' => $s->artists->pluck('name')->join(', '),
            'url' => route('songs.show', $s->slug),
        ])->values());
    }

    private function fingerprint(Request $request): string
    {
        return hash('sha256', $request->ip().'|'.substr((string) $request->userAgent(), 0, 200).'|'.config('app.key'));
    }
}
