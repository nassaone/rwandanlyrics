<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LyricRequest;
use App\Models\Song;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LyricRequestController extends Controller
{
    public function index(): View
    {
        $top = LyricRequest::query()->whereNotNull('song_id')
            ->selectRaw('song_id, count(*) as total, max(created_at) as latest')
            ->groupBy('song_id')->orderByDesc('total')->limit(50)->get();
        $songs = Song::with(['artists', 'currentLyric'])->whereIn('id', $top->pluck('song_id'))->get()->keyBy('id');
        $new = LyricRequest::query()->whereNull('song_id')->latest()->limit(100)->get();

        return view('admin.lyric-requests.index', compact('top', 'songs', 'new'));
    }

    public function destroy(LyricRequest $lyricRequest): RedirectResponse
    {
        $lyricRequest->delete();

        return back()->with('status', 'Request dismissed.');
    }
}
