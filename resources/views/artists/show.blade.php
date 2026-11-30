<x-layouts.app
    :title="$artist->seo_title ?: $artist->name.' - lyrics and songs'"
    :description="$artist->seo_description ?: (Str::limit(strip_tags((string) $artist->bio), 155) ?: 'Songs and lyrics by '.$artist->name.' on Vocal Vibes Nation.')"
    :robots="$artist->noindex ? 'noindex,follow' : 'index,follow'">
@push('head')
    <x-json-ld :data="\App\Support\SeoSchema::artist($artist)" />
@endpush
    <x-breadcrumbs :items="['Home' => route('home'), 'Artists' => route('artists.index'), $artist->name => null]" />
    <div class="mt-3"><x-share :title="$artist->name" :text="'Lyrics by '.$artist->name.' on '.config('app.name')" /></div>

    <header class="overflow-hidden rounded-3xl border border-accent-600/20 bg-surface">
        @if ($artist->banner)
            <img src="{{ $artist->banner->url() }}" alt="" class="h-40 w-full object-cover sm:h-56">
        @else
            <div class="relative h-28 bg-gradient-to-br from-accent-600/30 via-surface to-page sm:h-40" aria-hidden="true"><x-logo-mark class="absolute right-6 top-1/2 h-16 w-auto -translate-y-1/2 text-accent-600/15 sm:h-24" /></div>
        @endif
        <div class="flex flex-col gap-4 px-5 pb-6 sm:flex-row sm:items-end sm:px-8">
            <div class="relative z-10 -mt-12 shrink-0 sm:-mt-16">
                <x-avatar :media="$artist->image" :name="$artist->name" size="size-24 sm:size-32 text-4xl ring-4 ring-surface" />
            </div>
            <div class="min-w-0">
                <h1 class="flex flex-wrap items-center gap-2 text-3xl sm:text-5xl">{{ $artist->name }}@if ($artist->claimed_by)<span class="inline-flex items-center gap-1 rounded-full bg-accent-600 px-2.5 py-0.5 font-sans text-xs font-semibold text-on-accent" title="This profile is managed by the artist"><svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>Verified</span>@endif</h1>
                <p class="mt-1 text-sm text-muted">{{ $songs->total() }} {{ \Illuminate\Support\Str::plural('lyric', $songs->total()) }}, {{ $albums->count() }} {{ \Illuminate\Support\Str::plural('album', $albums->count()) }}</p>
                @if ($artist->genres->isNotEmpty())
        <ul class="mt-3 flex flex-wrap gap-2">
            @foreach ($artist->genres as $genre)
                <li><a href="{{ route('genres.show', $genre->slug) }}"><x-badge>{{ $genre->name }}</x-badge></a></li>
            @endforeach
        </ul>
    @endif
            </div>
        </div>
    </header>

    @php($social = array_filter((array) $artist->social_links, fn ($u) => is_string($u) && preg_match('#^https?://#i', $u)))
    @if ($artist->bio || $artist->website || $social)
        <section class="mt-6 max-w-2xl" aria-labelledby="about-artist">
            <h2 id="about-artist" class="mt-1">About {{ $artist->name }}</h2>
            @if ($artist->bio)
                <p class="mt-2 whitespace-pre-line">{{ $artist->bio }}</p>
            @endif
            @if ($artist->website || $social)
                <ul class="mt-3 flex flex-wrap gap-2 text-sm">
                    @if ($artist->website)
                        <li><a href="{{ $artist->website }}" target="_blank" rel="noopener nofollow" class="inline-flex min-h-9 items-center rounded-full border border-line px-3 hover:bg-surface">Website</a></li>
                    @endif
                    @foreach ($social as $key => $url)
                        <li><a href="{{ $url }}" target="_blank" rel="noopener nofollow" class="inline-flex min-h-9 items-center rounded-full border border-line px-3 hover:bg-surface">{{ \App\Http\Controllers\ProDashboardController::SOCIAL[$key] ?? ucfirst($key) }}</a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    @if ($albums->isNotEmpty())
        <section class="mt-8" aria-labelledby="albums">
            <h2 id="albums" class="mt-1">Albums</h2>
            <ul class="mt-2 md:grid md:grid-cols-2 md:gap-x-10">
                @foreach ($albums as $album)
                    <li class="my-1.5 rounded-xl border border-line bg-surface px-4 py-3 hover:border-accent-600/50">
                        <a href="{{ route('albums.show', $album->slug) }}" class="font-medium hover:text-accent-600">{{ $album->title }}</a>
                        @if ($album->release_date)<span class="text-sm text-muted"> ({{ $album->release_date->format('Y') }})</span>@endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mt-8" aria-labelledby="songs">
        <h2 id="songs" class="mt-1">Lyrics</h2>
        @if ($songs->isEmpty())
            <div class="mt-2"><x-empty-state title="No lyrics published for this artist yet" /></div>
        @else
            <ul class="mt-2 md:grid md:grid-cols-2 md:gap-x-10">
                @foreach ($songs as $song)
                    <x-song-row :song="$song" />
                @endforeach
            </ul>
            <div class="mt-6">{{ $songs->links() }}</div>
        @endif
    </section>

    @if ($similar->isNotEmpty())
        <section class="mt-10" aria-labelledby="similar">
            <h2 id="similar" class="mt-1">Similar artists</h2>
            <ul class="mt-3 grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                @foreach ($similar as $item)
                    <li>
                        <a href="{{ route('artists.show', $item->slug) }}" class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-3 hover:border-accent-600/50">
                            <x-avatar :media="$item->image" :name="$item->name" size="size-10" />
                            <span class="min-w-0 font-medium">{{ $item->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($moreInGenres->isNotEmpty())
        <section class="mt-10" aria-labelledby="more-genres">
            <h2 id="more-genres" class="mt-1">More lyrics you may like</h2>
            <ul class="mt-2 md:grid md:grid-cols-2 md:gap-x-10">
                @foreach ($moreInGenres as $item)
                    <x-song-row :song="$item" />
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
