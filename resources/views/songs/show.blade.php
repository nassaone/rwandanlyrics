@php($artistNames = $song->artists->pluck('name')->join(', '))
@php($hasInfo = $album || $song->track_number || $song->release_date || $song->language || $song->rights_holder)
@php($viewCount = app(\App\Services\ViewStats::class)->songViews($song->id))
@php($comments = \App\Models\SongComment::where('song_id', $song->id)->where('status', 'visible')->orderByRaw('pinned_at is null')->latest('id')->limit(100)->get())
<x-layouts.app
    :title="$song->seo_title ?: $song->title.' lyrics'.($artistNames ? ' - '.$artistNames : '')"
    :description="$song->seo_description ?: (($song->currentLyric ? 'Lyrics of ' : 'Watch and add the lyrics of ').$song->title.($artistNames ? ' by '.$artistNames : '').' on Vocal Vibes Nation.')"
    :robots="$song->noindex ? 'noindex,follow' : 'index,follow'"
    :og-image="route('social.song', $song->slug)">
    @push('head')
        <x-json-ld :data="\App\Support\SeoSchema::song($song)" />
    @endpush
    <x-breadcrumbs :items="['Home' => route('home'), 'Lyrics' => route('songs.index'), $song->title => null]" />

    <article class="lg:grid lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-10">
        <div class="min-w-0">
            <header class="flex items-start gap-4 sm:gap-5">
                <x-avatar :media="$song->cover" :name="$song->title" shape="square" size="size-24 sm:size-36 text-3xl shadow-2xl shadow-black/40 ring-1 ring-accent-600/30" />
                <div class="min-w-0">
                    <h1 class="text-3xl leading-tight sm:text-5xl">{{ $song->title }}</h1>
                    <p class="mt-2 text-lg text-muted">
                        @foreach ($song->artists as $artist)
                            @if (in_array($artist->id, $linkableArtistIds, true))
                                <a href="{{ route('artists.show', $artist->slug) }}" class="text-accent-600 hover:underline">{{ $artist->name }}</a>@else{{ $artist->name }}@endif{{ $loop->last ? '' : ', ' }}
                        @endforeach
                    </p>
                    @if ($song->genres->isNotEmpty())
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($song->genres as $genre)
                                <li><a href="{{ route('genres.show', $genre->slug) }}"><x-badge>{{ $genre->name }}</x-badge></a></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </header>

            <div class="mt-5 flex flex-wrap items-center gap-2 text-sm">
                @if ($viewCount > 0)
                    <span class="inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap px-1 text-muted" data-views><svg width="18" height="18" class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>{{ \App\Services\ViewStats::compact($viewCount) }} {{ \Illuminate\Support\Str::plural('view', $viewCount) }}</span>
                @endif
                @if (! empty($song->lyrics_sync) && $song->youtube_id)
                <a href="{{ route('songs.karaoke', $song->slug) }}" data-karaoke-link class="inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-accent-600 px-3.5 text-sm font-semibold text-on-accent transition-colors hover:bg-accent-700">
                    <svg width="18" height="18" class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                    Karaoke
                </a>
                @endif
                <x-favorite-button :song="$song" />
                <a href="#comments" class="inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-line px-3.5 font-medium transition-colors hover:border-accent-600/60 hover:text-accent-600" data-comments-link>
                    <svg width="18" height="18" class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1.1-4.6A8 8 0 1 1 21 12z"/></svg>
                    Comments @if ($comments->count() > 0)<span class="rounded-full bg-accent-600/20 px-2 text-xs font-semibold text-accent-600">{{ $comments->count() >= 100 ? '100+' : $comments->count() }}</span>@endif
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </a>
            </div>

            @if ($song->description)
                <p class="mt-5 max-w-2xl whitespace-pre-line text-muted">{{ $song->description }}</p>
            @endif

            @if ($song->youtube_id)
                <div class="mt-6 lg:hidden"><x-song-video :song="$song" /></div>
            @endif

            <x-ad-slot name="song_top" />

            <section class="mt-6" aria-labelledby="lyrics-heading">
                <h2 id="lyrics-heading" class="sr-only">Lyrics</h2>
                <x-lyrics-toolbar :song="$song" :artists="$artistNames" :body="$song->currentLyric?->body" />
                @if ($song->currentLyric)
                    <div class="mt-2 overflow-hidden rounded-2xl border border-accent-600/25 bg-surface shadow-xl shadow-black/20"><div class="flex h-1" aria-hidden="true"><span class="flex-[3] bg-accent-600"></span><span class="flex-1 bg-sun"></span><span class="flex-1 bg-sky"></span></div><div class="px-5 py-8 sm:px-10">
                        <x-lyrics-body :text="$song->currentLyric->body" /></div>
                    </div>
                    @if ($contributor)
                        <p class="mt-3 text-sm text-muted" data-contributor>Lyrics contributed by <span class="font-medium text-ink">{{ $contributor->name }}</span></p>
                    @endif
                @else
                    <div class="rounded-2xl border border-dashed border-accent-600/40 bg-surface px-6 py-12 text-center">
                        <p class="text-lg font-semibold">Lyrics are not available for this song yet</p>
                        <p class="mx-auto mt-2 max-w-md text-sm text-muted">Know the words? Add them. An editor reviews every submission, and your name is shown as the contributor once the lyrics are approved.</p>
                        <a href="{{ route('contribute.create', ['song' => $song->slug]) }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-md bg-accent-600 px-5 py-2 text-sm font-medium text-on-accent hover:bg-accent-700">Add lyrics</a>
                        <form method="post" action="{{ route('lyrics.request.song', $song->slug) }}" class="mx-auto mt-3 max-w-sm space-y-2" x-data="{}"
                              @submit="try { const k = 'vvn:requests'; const l = JSON.parse(localStorage.getItem(k) || '[]').filter((s) => s !== @js($song->slug)); l.unshift(@js($song->slug)); localStorage.setItem(k, JSON.stringify(l.slice(0, 50))); } catch (e) {}">
                            @csrf
                            <label for="req-email" class="sr-only">Email me when it is added (optional)</label>
                            <input id="req-email" type="email" name="email" maxlength="190" autocomplete="email" placeholder="Email me when it is added (optional)" class="w-full rounded-xl border border-line bg-page px-4 py-3 text-base placeholder:text-muted focus:border-accent-600 focus:outline-none focus:ring-2 focus:ring-accent-600/30">
                            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-md border border-line bg-page px-5 py-2 text-sm font-medium hover:bg-accent-50">Request these lyrics</button>
                            <p class="text-xs text-muted">With an email, we write to you once when the lyrics are added, then delete it. Without one, this phone shows you a notice on your next visit.</p>
                        </form>
                        @php($asked = \App\Models\LyricRequest::where('song_id', $song->id)->count())
                        @if ($asked > 0)
                            <p class="mt-3 text-xs text-muted">{{ $asked === 1 ? '1 person has asked' : number_format($asked).' people have asked' }} for these lyrics.</p>
                        @endif
                        @if (session('lyric_request'))
                            <p class="mt-3 text-sm font-medium" role="status">{{ session('lyric_request') }}</p>
                        @endif
                    </div>
                @endif
            </section>

            <x-song-meaning :song="$song" />
            <x-song-comments :song="$song" :comments="$comments" />

            <x-ad-slot name="song_bottom" />
        </div>

        <aside class="mt-8 space-y-6 lg:mt-0 lg:sticky lg:top-24 lg:self-start" aria-label="Video, artist and song information">
            @if ($song->youtube_id)
                <div class="hidden lg:block"><x-song-video :song="$song" /></div>
            @endif

            @if ($moreArtist)
                <section class="rounded-2xl border border-line bg-surface p-5" aria-label="About the artist">
                    <div class="flex items-center gap-3">
                        <x-avatar :media="$moreArtist->image" :name="$moreArtist->name" size="size-14 text-lg" />
                        <a href="{{ route('artists.show', $moreArtist->slug) }}" class="min-w-0 font-display text-xl font-semibold hover:text-accent-600">{{ $moreArtist->name }}</a>
                    </div>
                    <a href="{{ route('artists.show', $moreArtist->slug) }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-md border border-line bg-page px-4 py-2 text-sm font-medium hover:bg-accent-50">View all lyrics by {{ $moreArtist->name }}</a>
                </section>
            @endif

            @if ($hasInfo)
                <section class="rounded-2xl border border-line bg-surface p-5" aria-labelledby="about-heading">
                    <h2 id="about-heading" class="text-base">About this song</h2>
                    <dl class="mt-3 divide-y divide-line text-sm">
                        @if ($album)
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-muted">Album</dt>
                                <dd class="text-right"><a href="{{ route('albums.show', $album->slug) }}" class="text-accent-600 hover:underline">{{ $album->title }}</a></dd>
                            </div>
                        @endif
                        @if ($song->track_number)
                            <div class="flex justify-between gap-4 py-2"><dt class="text-muted">Track</dt><dd>{{ $song->track_number }}</dd></div>
                        @endif
                        @if ($song->release_date)
                            <div class="flex justify-between gap-4 py-2"><dt class="text-muted">Released</dt><dd>{{ $song->release_date->format('j F Y') }}</dd></div>
                        @endif
                        @if ($song->language)
                            <div class="flex justify-between gap-4 py-2"><dt class="text-muted">Language</dt><dd>{{ $song->language->name }}</dd></div>
                        @endif
                        @if ($song->rights_holder)
                            <div class="flex justify-between gap-4 py-2"><dt class="text-muted">Rights holder</dt><dd class="text-right">{{ $song->rights_holder }}</dd></div>
                        @endif
                    </dl>
                </section>
            @endif

            <section class="rounded-2xl border border-line bg-surface p-5" aria-labelledby="report-heading">
                <h2 id="report-heading" class="text-base">Something wrong with these lyrics?</h2>
                <p class="mt-1 text-sm text-muted">Tell us about a mistake or send the corrected text. Rights holders can ask for removal on the takedown page.</p>
                <div class="mt-4 flex flex-col gap-2">
                    <a href="{{ route('legal.corrections') }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-line bg-page px-4 py-2 text-sm font-medium hover:bg-accent-50">Report an error</a>
                    @can('create', \App\Models\Submission::class)
                        <a href="{{ route('contribute.create', ['song' => $song->slug]) }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-line bg-page px-4 py-2 text-sm font-medium hover:bg-accent-50">Suggest a correction</a>
                    @endcan
                    <a href="{{ route('legal.takedown') }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-line bg-page px-4 py-2 text-sm font-medium hover:bg-accent-50">Copyright and takedown requests</a>
                </div>
            </section>
        </aside>
    </article>

    @if ($moreArtist && $moreFromArtist->isNotEmpty())
        <section class="mt-10" aria-labelledby="more-artist">
            <h2 id="more-artist" class="mt-1">More from {{ $moreArtist->name }}</h2>
            <ul class="mt-2 md:grid md:grid-cols-2 md:gap-x-10">
                @foreach ($moreFromArtist as $item)
                    <x-song-row :song="$item" />
                @endforeach
            </ul>
            <p class="mt-3 text-sm"><a href="{{ route('artists.show', $moreArtist->slug) }}" class="text-accent-600 hover:underline">See all songs by {{ $moreArtist->name }}</a></p>
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section class="mt-10" aria-labelledby="related">
            <h2 id="related" class="mt-1">Related songs</h2>
            <ul class="mt-2 md:grid md:grid-cols-2 md:gap-x-10">
                @foreach ($related as $item)
                    <x-song-row :song="$item" />
                @endforeach
            </ul>
        </section>
    @endif

    @if ($latest->isNotEmpty())
        <section class="mt-10" aria-labelledby="latest">
            <h2 id="latest" class="mt-1">New lyrics</h2>
            <ul class="mt-2 md:grid md:grid-cols-2 md:gap-x-10">
                @foreach ($latest as $item)
                    <x-song-row :song="$item" />
                @endforeach
            </ul>
            <p class="mt-3 text-sm"><a href="{{ route('songs.index') }}" class="text-accent-600 hover:underline">Browse all lyrics</a></p>
        </section>
    @endif
</x-layouts.app>
