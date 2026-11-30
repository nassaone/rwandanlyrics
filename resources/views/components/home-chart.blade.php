@php($entries = app(\App\Http\Controllers\ChartController::class)->entries('week', 10))
@if ($entries->isNotEmpty())
    <section class="mt-10" aria-labelledby="home-chart">
        <div class="flex items-baseline justify-between gap-3">
            <h2 id="home-chart" class="mt-1">Top 10 this week</h2>
            <a href="{{ route('charts.index') }}" class="text-sm font-medium text-accent-600 hover:underline">Full chart</a>
        </div>
        <ol class="mt-3 space-y-2">
            @foreach ($entries as $e)
                @php($song = $e['song'])
                @php($thumb = $song->cover ?? $song->album?->cover ?? $song->artists->first()?->image)
                <li>
                    <a href="{{ route('songs.show', $song->slug) }}" class="group flex items-center gap-3 rounded-2xl border {{ $e['rank'] <= 3 ? 'border-accent-600/40' : 'border-line' }} bg-surface p-2.5 transition-colors hover:border-accent-600/70 sm:p-3">
                        <span class="w-8 shrink-0 text-center font-display text-2xl font-semibold {{ $e['rank'] <= 3 ? 'text-accent-600' : 'text-muted' }}">{{ $e['rank'] }}</span>
                        <x-avatar :media="$thumb" :name="$song->title" shape="square" size="size-12" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold group-hover:text-accent-600">{{ $song->title }}</span>
                            <span class="block truncate text-sm text-muted">{{ $song->artists->pluck('name')->join(', ') }}</span>
                        </span>
                        <span class="w-12 shrink-0 text-right text-sm font-medium">
                            @if ($e['move'] === 'new')<span class="text-sun">New</span>
                            @elseif ($e['move'] === 'up')<span class="text-green-500" aria-label="Up {{ $e['delta'] }}">▲ {{ $e['delta'] }}</span>
                            @elseif ($e['move'] === 'down')<span class="text-red-500" aria-label="Down {{ $e['delta'] }}">▼ {{ $e['delta'] }}</span>
                            @else<span class="text-muted" aria-label="No change">–</span>@endif
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>
    </section>
@endif
