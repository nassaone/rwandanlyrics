<x-layouts.app title="Artists" description="Browse Rwandan artists on Vocal Vibes Nation." :robots="$filtered ? 'noindex,follow' : 'index,follow'">
    <x-breadcrumbs :items="['Home' => route('home'), 'Artists' => null]" />
    <h1 class="text-4xl sm:text-5xl">Artists</h1>
    <p class="mt-1 text-sm text-muted">
        {{ number_format($total) }} {{ \Illuminate\Support\Str::plural('artist', $total) }}@if ($genre) in {{ $genre->name }}@endif
        @if ($sort === 'trending') · based on views in the last 14 days @endif
    </p>
    <x-list-filters route="artists.index" :tabs="['az' => 'A to Z', 'newest' => 'Newest', 'trending' => 'Trending']" :sort="$sort" default="az" :genres="$genres" :genre="$genre" />
    @if ($artists->isEmpty())
        <div class="mt-6">
            <x-empty-state :title="$filtered ? ($sort === 'trending' && ! $genre ? 'Nothing is trending yet' : 'No artists match these filters') : 'No artists published yet'" />
            @if ($filtered)
                <p class="mt-3 text-center"><a href="{{ route('artists.index') }}" class="text-accent-600 hover:underline">Clear filters</a></p>
            @endif
        </div>
    @else
        <ul class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach ($artists as $artist)
                <li><a href="{{ route('artists.show', $artist->slug) }}" class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-3 font-medium leading-snug transition-colors hover:border-accent-600/60"><x-avatar :media="$artist->image" :name="$artist->name" /><span class="min-w-0">{{ $artist->name }}@if (! empty($artist->claimed_by))<svg class="size-4 shrink-0 text-accent-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg><span class="sr-only">Verified</span>@endif</span></a></li>
            @endforeach
        </ul>
        @if ($artists instanceof \Illuminate\Contracts\Pagination\Paginator && $artists->hasPages())
            <div class="mt-6">{{ $artists->links() }}</div>
        @endif
    @endif
</x-layouts.app>
