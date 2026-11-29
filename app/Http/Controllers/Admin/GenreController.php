<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GenreRequest;
use App\Models\Genre;
use App\Support\AuditLogger;
use App\Support\Redirects;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class GenreController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Genre::class);

        $all = Genre::withCount('songs')->orderBy('name')->get();
        $suggestions = $all
            ->groupBy(fn ($g) => rtrim((string) preg_replace('/[^a-z0-9]/', '', mb_strtolower($g->name)), 's'))
            ->filter(fn ($group) => $group->count() > 1)->values();

        return view('admin.genres.index', [
            'genres' => Genre::withCount('songs')->orderBy('name')->paginate(50),
            'all' => $all,
            'suggestions' => $suggestions,
        ]);
    }

    public function store(GenreRequest $request): RedirectResponse
    {
        Gate::authorize('create', Genre::class);

        $genre = Genre::create($request->safe()->only(['name', 'slug', 'description']));
        AuditLogger::record('genre.created', $genre);

        return redirect()->route('admin.genres.index')->with('status', 'Genre created.');
    }

    public function edit(Genre $genre): View
    {
        Gate::authorize('update', $genre);

        return view('admin.genres.edit', compact('genre'));
    }

    public function update(GenreRequest $request, Genre $genre): RedirectResponse
    {
        Gate::authorize('update', $genre);

        $oldSlug = $genre->slug;
        $data = $request->safe()->only(['name', 'slug', 'description']);
        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }

        $genre->update($data);
        AuditLogger::record('genre.updated', $genre);

        if ($genre->slug !== $oldSlug) {
            Redirects::record(route('genres.show', $oldSlug, false), route('genres.show', $genre->slug, false));
        }

        return redirect()->route('admin.genres.index')->with('status', 'Genre saved.');
    }

    /** Moves everything from one genre onto another, redirects the old page, and deletes the old genre. */
    public function merge(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source_id' => ['required', 'integer', 'exists:genres,id'],
            'target_id' => ['required', 'integer', 'exists:genres,id', 'different:source_id'],
        ], ['target_id.different' => 'Choose two different genres.']);

        $source = Genre::findOrFail($data['source_id']);
        $target = Genre::findOrFail($data['target_id']);
        Gate::authorize('delete', $source);

        $moved = DB::transaction(function () use ($source, $target, $request) {
            $targetSongs = DB::table('genre_song')->where('genre_id', $target->id)->pluck('song_id');
            $moved = DB::table('genre_song')->where('genre_id', $source->id)->whereNotIn('song_id', $targetSongs)->count();
            DB::table('genre_song')->where('genre_id', $source->id)->whereIn('song_id', $targetSongs)->delete();
            DB::table('genre_song')->where('genre_id', $source->id)->update(['genre_id' => $target->id]);

            $targetArtists = DB::table('genre_artist')->where('genre_id', $target->id)->pluck('artist_id');
            DB::table('genre_artist')->where('genre_id', $source->id)->whereIn('artist_id', $targetArtists)->delete();
            DB::table('genre_artist')->where('genre_id', $source->id)->update(['genre_id' => $target->id]);

            Redirects::record(route('genres.show', $source->slug, false), route('genres.show', $target->slug, false), $request->user());
            AuditLogger::record('genre.merged', $target, ['merged_name' => $source->name, 'merged_id' => $source->id, 'songs_moved' => $moved], $request->user());
            $source->delete();

            return $moved;
        });

        return redirect()->route('admin.genres.index')
            ->with('status', "Merged \"{$source->name}\" into \"{$target->name}\" ({$moved} song(s) moved).");
    }

    public function destroy(Genre $genre): RedirectResponse
    {
        Gate::authorize('delete', $genre);

        AuditLogger::record('genre.deleted', $genre);
        $genre->delete();

        return redirect()->route('admin.genres.index')->with('status', 'Genre deleted.');
    }
}
