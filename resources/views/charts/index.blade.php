@php
    $labels = ['week' => 'This week', 'month' => 'This month', 'all' => 'All time'];
    $title = 'Top 20 lyrics '.strtolower($labels[$period]);
@endphp
<x-layouts.app :title="$title" description="The most read Rwandan and East African lyrics on Vocal Vibes Nation, ranked by real views." :robots="$period === 'week' ? 'index,follow' : 'noindex,follow'">
    <x-breadcrumbs :items="['Home' => route('home'), 'Charts' => null]" />
    <h1 class="text-4xl sm:text-5xl">Top 20 lyrics</h1>
    <p class="mt-1 text-sm text-muted">Ranked by real reads on Vocal Vibes Nation. Updated every few minutes.</p>

    <nav aria-label="Chart period" class="mt-4 flex flex-wrap gap-2">
        @foreach ($labels as $key => $label)
            <a href="{{ route('charts.index', $key === 'week' ? [] : ['period' => $key]) }}" @if ($period === $key) aria-current="true" @endif
               class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium {{ $period === $key ? 'bg-accent-600 text-on-accent' : 'border border-line text-ink hover:border-accent-600/60 hover:bg-surface' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @if ($entries->isEmpty())
        <div class="mt-6"><x-empty-state title="No chart yet" message="The chart fills in as people read lyrics. Check back soon." /></div>
    @else
        <ol class="mt-5 space-y-2">
            @foreach ($entries as $e)
                @php($song = $e['song'])
                @php($thumb = $song->cover ?? $song->album?->cover ?? $song->artists->first()?->image)
                <li>
                    <a href="{{ route('songs.show', $song->slug) }}" class="group flex items-center gap-3 rounded-2xl border {{ $e['rank'] <= 3 ? 'border-accent-600/40' : 'border-line' }} bg-surface p-3 transition-colors hover:border-accent-600/70 sm:gap-4 sm:p-4">
                        <span class="w-9 shrink-0 text-center font-display text-3xl font-semibold {{ $e['rank'] <= 3 ? 'text-accent-600' : 'text-muted' }}">{{ $e['rank'] }}</span>
                        <x-avatar :media="$thumb" :name="$song->title" shape="square" size="size-14 sm:size-16" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold group-hover:text-accent-600">{{ $song->title }}</span>
                            <span class="block truncate text-sm text-muted">{{ $song->artists->pluck('name')->join(', ') }}</span>
                        </span>
                        <span class="shrink-0 text-right text-sm">
                            <span class="block font-medium">{{ \App\Services\ViewStats::compact($e['views']) }}</span>
                            <span class="block text-xs">
                                @if ($e['move'] === 'new')<span class="font-semibold text-sun">New</span>
                                @elseif ($e['move'] === 'up')<span class="text-green-500" aria-label="Up {{ $e['delta'] }}">▲ {{ $e['delta'] }}</span>
                                @elseif ($e['move'] === 'down')<span class="text-red-500" aria-label="Down {{ $e['delta'] }}">▼ {{ $e['delta'] }}</span>
                                @elseif ($e['move'] === 'same')<span class="text-muted" aria-label="No change">–</span>
                                @else<span class="text-muted">reads</span>@endif
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>
    @endif
</x-layouts.app>
