@php($artistNames = $album->artists->pluck('name')->join(', '))
<x-layouts.app
    :title="$album->seo_title ?: $album->title.($artistNames ? ' - '.$artistNames : '')"
    :description="$album->seo_description ?: ($album->title.' tracklist and lyrics on Vocal Vibes Nation.')"
    :robots="$album->noindex ? 'noindex,follow' : 'index,follow'">
@push('head')
    <x-json-ld :data="\App\Support\SeoSchema::album($album)" />
@endpush
    <x-breadcrumbs :items="['Home' => route('home'), $album->title => null]" />
    <div class="mt-3"><x-share :title="$album->title" :text="'Lyrics from '.$album->title.' on '.config('app.name')" /></div>

    <x-media-image :media="$album->cover" class="mb-5 max-h-80 rounded-2xl shadow-2xl shadow-black/40 ring-1 ring-accent-600/30" />
    <h1 class="text-3xl sm:text-5xl">{{ $album->title }}</h1>
    <p class="mt-1 text-muted">
        @foreach ($album->artists as $artist)
            @if (in_array($artist->id, $linkableArtistIds, true))
                <a href="{{ route('artists.show', $artist->slug) }}" class="text-accent-600 hover:underline">{{ $artist->name }}</a>@else{{ $artist->name }}@endif{{ $loop->last ? '' : ', ' }}
        @endforeach
    </p>
    <p class="mt-1 text-sm text-muted">
        {{ ucfirst($album->type->value) }}@if ($album->release_date) &middot; {{ $album->release_date->format('j F Y') }}@endif
    </p>

    @if ($album->description)
        <p class="mt-4 whitespace-pre-line">{{ $album->description }}</p>
    @endif

    <section class="mt-8" aria-labelledby="tracks">
        <h2 id="tracks" class="mt-1">Tracklist</h2>
        @if ($tracks->isEmpty())
            <div class="mt-2"><x-empty-state title="No lyrics published for this album yet" /></div>
        @else
            <ol class="mt-2">
                @foreach ($tracks as $track)
                    <li class="flex items-center gap-4 border-b border-line py-3 last:border-0">
                        <span class="w-6 text-right font-display text-xl text-accent-600">{{ $track->track_number ?? $loop->iteration }}</span>
                        <a href="{{ route('songs.show', $track->slug) }}" class="font-medium hover:text-accent-600">{{ $track->title }}</a>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if ($mainArtist && $otherAlbums->isNotEmpty())
        <section class="mt-10" aria-labelledby="other-albums">
            <h2 id="other-albums" class="mt-1">Other albums by {{ $mainArtist->name }}</h2>
            <ul class="mt-3 grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                @foreach ($otherAlbums as $item)
                    <li>
                        <a href="{{ route('albums.show', $item->slug) }}" class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-3 transition-colors hover:border-accent-600/60">
                            <x-avatar :media="$item->cover" :name="$item->title" shape="square" size="size-12" />
                            <span class="min-w-0 font-medium">{{ $item->title }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($mainArtist && $moreSongs->isNotEmpty())
        <section class="mt-10" aria-labelledby="more-songs">
            <h2 id="more-songs" class="mt-1">More lyrics by {{ $mainArtist->name }}</h2>
            <ul class="mt-2 md:grid md:grid-cols-2 md:gap-x-10">
                @foreach ($moreSongs as $item)
                    <x-song-row :song="$item" />
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
