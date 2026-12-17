@php
    // Most read lyrics: last 30 days, or all time while the site is still small.
    // Only song ids are cached (5 minutes); the songs are loaded fresh so takedowns apply at once.
    try {
        $ids = \Illuminate\Support\Facades\Cache::remember('home.popular.ids.v2', 300, function () {
            $stats = app(\App\Services\ViewStats::class);
            $list = $stats->popularSongs(30, 10);
            if ($list->count() < 4) {
                $list = $stats->popularSongs(null, 10);
            }

            return $list->pluck('id')->map(fn ($id) => (int) $id)->all();
        });
        $popular = $ids
            ? \App\Models\Song::publiclyVisible()->with(['artists', 'cover', 'album.cover'])->whereIn('songs.id', $ids)->get()
                ->sortBy(fn ($s) => array_search($s->id, $ids))->values()
            : collect();
    } catch (\Throwable $e) {
        $popular = collect();
    }
@endphp
@if ($popular->count() >= 3)
    <section class="mt-10" aria-labelledby="popular-lyrics">
        <div class="flex items-baseline justify-between gap-3">
            <h2 id="popular-lyrics" class="mt-1">Popular lyrics</h2>
            <a href="{{ route('charts.index') }}" class="text-sm font-medium text-accent-600 hover:underline">Weekly chart</a>
        </div>
        <ul class="mt-2 md:grid md:grid-cols-2 md:gap-x-10">
            @foreach ($popular as $song)
                <x-song-row :song="$song" />
            @endforeach
        </ul>
    </section>
@endif
