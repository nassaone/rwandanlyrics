@php
    $label = $letter === '#' ? 'a number or symbol' : $letter;
    $slug = fn ($l) => $l === '#' ? 'other' : strtolower($l);
@endphp
<x-layouts.app :title="'Lyrics starting with '.($letter === '#' ? '0-9' : $letter)"
    :description="'Rwandan and East African song lyrics that start with '.$label.' on Vocal Vibes Nation.'"
    :robots="$songs->isEmpty() ? 'noindex,follow' : 'index,follow'">
    <x-breadcrumbs :items="['Home' => route('home'), 'Lyrics A to Z' => route('lyrics.az'), $letter => null]" />
    <h1 class="text-4xl sm:text-5xl">Lyrics A to Z</h1>
    <p class="mt-1 text-sm text-muted">Every song on Vocal Vibes Nation, by title.</p>

    <nav aria-label="Letters" class="mt-4 flex flex-wrap gap-1.5">
        @foreach (array_merge(range('A', 'Z'), ['#']) as $l)
            @if (($counts[$l] ?? 0) > 0)
                <a href="{{ route('lyrics.az', $slug($l)) }}" @if ($l === $letter) aria-current="true" @endif
                   class="inline-flex size-10 items-center justify-center rounded-xl text-sm font-semibold {{ $l === $letter ? 'bg-accent-600 text-on-accent' : 'border border-line hover:border-accent-600/60 hover:text-accent-600' }}">{{ $l }}</a>
            @else
                <span class="inline-flex size-10 items-center justify-center rounded-xl text-sm text-muted/50" aria-hidden="true">{{ $l }}</span>
            @endif
        @endforeach
    </nav>

    <h2 class="mt-8">{{ $letter === '#' ? 'Numbers and symbols' : 'Songs starting with '.$letter }} <span class="text-muted">({{ number_format($songs->total()) }})</span></h2>

    @if ($songs->isEmpty())
        <div class="mt-4"><x-empty-state title="No lyrics start with this letter yet" /></div>
    @else
        <ul class="mt-3 divide-y divide-line rounded-2xl border border-line bg-surface md:columns-2 md:divide-y-0">
            @foreach ($songs as $song)
                <li class="break-inside-avoid border-b border-line px-4 py-3 last:border-0 md:border-b">
                    <a href="{{ route('songs.show', $song->slug) }}" class="font-medium hover:text-accent-600">{{ $song->title }}</a>
                    <span class="text-sm text-muted"> {{ $song->artists->pluck('name')->join(', ') }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $songs->links() }}</div>
    @endif
</x-layouts.app>
