<x-layouts.app title="Artist dashboard" robots="noindex,follow">
    <h1 class="text-3xl font-bold">Artist dashboard</h1>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-line bg-accent-50 p-4 text-sm" role="status">{{ session('status') }}</div>
    @endif

    @foreach ($cards as $c)
        @php($artist = $c['artist'])
        <section class="mt-8 rounded-2xl border border-line bg-surface p-5 sm:p-6" aria-labelledby="artist-{{ $artist->id }}">
            <div class="flex flex-wrap items-center gap-4">
                <x-avatar :media="$artist->image" :name="$artist->name" size="size-16 text-2xl" />
                <div class="min-w-0">
                    <h2 id="artist-{{ $artist->id }}" class="text-2xl font-bold">{{ $artist->name }}</h2>
                    <a href="{{ route('artists.show', $artist->slug) }}" class="text-sm text-accent-600 hover:underline">View your public page</a>
                </div>
            </div>

            <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([['Song views, last 30 days', $c['song_views_30']], ['Song views, all time', $c['song_views_all']], ['Page views, last 30 days', $c['page_views_30']], ['Songs on the site', $c['songs']]] as [$label, $value])
                    <div class="rounded-xl border border-line bg-page p-4">
                        <dd class="text-2xl font-bold">{{ number_format($value) }}</dd>
                        <dt class="text-sm text-muted">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>

            @if ($c['top']->isNotEmpty())
                <h3 class="mt-6 text-lg font-semibold">Most viewed songs, last 30 days</h3>
                <ol class="mt-2 divide-y divide-line rounded-xl border border-line bg-page">
                    @foreach ($c['top'] as $song)
                        <li class="flex justify-between gap-3 px-4 py-2 text-sm"><span class="min-w-0 truncate">{{ $song->title }}</span><span class="text-muted">{{ number_format($song->total) }} views</span></li>
                    @endforeach
                </ol>
            @endif

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('pro.artist.edit', $artist) }}" class="inline-flex min-h-11 items-center rounded-full bg-accent-600 px-5 font-medium text-on-accent hover:bg-accent-700">Edit your profile</a>
                <a href="{{ route('contribute.create', ['artist' => $artist->name]) }}" class="inline-flex min-h-11 items-center rounded-full border border-line px-5 font-medium hover:bg-page">Add a song or lyrics</a>
            </div>
        </section>
    @endforeach

    <section class="mt-10" aria-labelledby="sub-heading">
        <h2 id="sub-heading" class="text-xl font-bold">Your submissions</h2>
        @if ($submissions->isEmpty())
            <p class="mt-2 text-sm text-muted">Songs and lyrics you send are reviewed by an editor before they go live. Use "Add a song or lyrics" above.</p>
        @else
            <ul class="mt-3 divide-y divide-line rounded-2xl border border-line bg-surface">
                @foreach ($submissions as $s)
                    <li class="flex flex-wrap items-center justify-between gap-2 p-4">
                        <span class="font-medium">{{ $s->title }} <span class="font-normal text-muted">by {{ $s->artist_name }}</span></span>
                        <span class="rounded-full border border-line px-3 py-0.5 text-sm">{{ \Illuminate\Support\Str::headline($s->status->value) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>
