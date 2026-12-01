<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Saved songs live in the visitor's own browser. The server only renders the rows for the slugs it is given. */
class FavoritesController extends Controller
{
    public function index(): View
    {
        return view('favorites.index');
    }

    public function songs(Request $request): View
    {
        $slugs = collect(explode(',', (string) $request->query('slugs')))
            ->map(fn ($s) => trim($s))->filter(fn ($s) => preg_match('/^[A-Za-z0-9-]{1,200}$/', $s))->unique()->take(100)->values();

        $found = Song::publiclyVisible()->with(['artists.image', 'cover', 'album.cover'])->whereIn('songs.slug', $slugs)->get()->keyBy('slug');
        $songs = $slugs->map(fn ($s) => $found[$s] ?? null)->filter()->values();

        return view('favorites.list', compact('songs'));
    }
}
