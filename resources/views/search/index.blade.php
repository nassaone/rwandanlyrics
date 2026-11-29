<x-layouts.app :title="$searched ? 'Search results for '.$q : 'Search'" robots="noindex,follow">
    <h1 class="text-4xl sm:text-5xl">{{ $searched ? 'Results for "'.$q.'"' : 'Search' }}</h1>

    @if (! $searched)
        <p class="mt-2 text-muted">
            @if ($q === '')
                Type a song, artist or album name in the box above.
            @else
                Please type at least {{ \App\Services\SearchService::MIN_LENGTH }} characters.
            @endif
        </p>
    @else
        @php $none = $songs->total() === 0 && $artists->isEmpty() && $albums->isEmpty() && $lyricSongs->isEmpty(); @endphp

        @if ($none)
            @if ($suggestion)
                <p class="mt-4 text-lg">Did you mean <a href="{{ route('search', ['q' => $suggestion]) }}" class="font-semibold text-accent-600 underline">{{ $suggestion }}</a>?</p>
            @endif
            <div class="mt-6">
                <x-empty-state title="No results" message="Try a different spelling, or search for just the artist name." />
            </div>
        @endif

        @if ($artists->isNotEmpty())
            <section class="mt-8" aria-labelledby="artists-results">
                <h2 id="artists-results" class="mt-1">Artists</h2>
                <ul class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($artists as $artist)
                        <li><a href="{{ route('artists.show', $artist->slug) }}" class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-3 font-medium leading-snug transition-colors hover:border-accent-600/60"><x-avatar :media="$artist->image" :name="$artist->name" /><span class="min-w-0">{{ $artist->name }}@if (! empty($artist->claimed_by))<svg class="size-4 shrink-0 text-accent-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg><span class="sr-only">Verified</span>@endif</span></a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($albums->isNotEmpty())
            <section class="mt-8" aria-labelledby="albums-results">
                <h2 id="albums-results" class="mt-1">Albums</h2>
                <ul class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($albums as $album)
                        <li class="flex items-center gap-4 rounded-2xl border border-line bg-surface p-3 hover:border-accent-600/60"><x-avatar :media="$album->cover" :name="$album->title" shape="square" size="size-16" /><div class="min-w-0">
                            <a href="{{ route('albums.show', $album->slug) }}" class="font-medium hover:text-accent-600">{{ $album->title }}</a>
                            <p class="text-sm text-muted">{{ $album->artists->pluck('name')->join(', ') }}</p></div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($songs->total() > 0)
            <section class="mt-8" aria-labelledby="songs-results">
                <h2 id="songs-results" class="mt-1">Songs ({{ $songs->total() }})</h2>
                <ul class="mt-2">
                    @foreach ($songs as $song)
                        <x-song-row :song="$song" />
                    @endforeach
                </ul>
                <div class="mt-6">{{ $songs->links() }}</div>
            </section>
        @endif

        @if ($lyricSongs->isNotEmpty())
            <section class="mt-8" aria-labelledby="lyrics-results">
                <h2 id="lyrics-results" class="mt-1">Found in lyrics</h2>
                <ul class="mt-2">
                    @foreach ($lyricSongs as $song)
                        @php([$before, $match, $after] = $song->snippet_parts)
                        <li class="border-b border-line last:border-0">
                            <a href="{{ route('songs.show', $song->slug) }}" class="-mx-2 block rounded-xl px-2 py-3 hover:bg-surface">
                                <span class="block font-medium text-ink">{{ $song->title }} <span class="font-normal text-muted">{{ $song->artists->pluck('name')->join(', ') }}</span></span>
                                <span class="mt-1 block font-serif text-sm text-muted">{{ $before }}@if ($match !== '')<mark class="rounded bg-sun px-0.5 text-on-sun">{{ $match }}</mark>@endif{{ $after }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif
</x-layouts.app>
