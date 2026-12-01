<x-layouts.app :title="($category ? $category.' news' : 'Music news from Rwanda and East Africa')"
    description="New releases, artist profiles, interviews, song meanings and chart news from Rwanda and East Africa on Vocal Vibes Nation."
    :robots="($category || $articles->currentPage() > 1) ? 'noindex,follow' : 'index,follow'">
    <x-breadcrumbs :items="['Home' => route('home'), 'News' => null]" />
    <h1 class="text-4xl sm:text-5xl">Music news</h1>
    <p class="mt-1 text-sm text-muted">New releases, artist stories and the songs people are reading, from Rwanda and East Africa.</p>

    <nav aria-label="News categories" class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
        <a href="{{ route('news.index') }}" class="inline-flex min-h-10 shrink-0 items-center rounded-full px-4 text-sm font-medium {{ ! $category ? 'bg-accent-600 text-on-accent' : 'border border-line hover:border-accent-600/60' }}">All</a>
        @foreach (\App\Models\NewsArticle::CATEGORIES as $c)
            <a href="{{ route('news.index', ['category' => $c]) }}" class="inline-flex min-h-10 shrink-0 items-center rounded-full px-4 text-sm font-medium {{ $category === $c ? 'bg-accent-600 text-on-accent' : 'border border-line hover:border-accent-600/60' }}">{{ $c }}</a>
        @endforeach
    </nav>

    @if ($articles->isEmpty())
        <div class="mt-6"><x-empty-state title="No news yet" message="Stories about Rwandan and East African music are coming soon." /></div>
    @else
        <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($articles as $a)
                <li>
                    <a href="{{ route('news.show', $a->slug) }}" class="group flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-surface transition-colors hover:border-accent-600/60">
                        @if ($a->coverUrl())
                            <img src="{{ $a->coverUrl() }}" alt="{{ $a->cover_alt }}" loading="lazy" class="aspect-video w-full object-cover">
                        @else
                            <div class="grid aspect-video w-full place-items-center bg-gradient-to-br from-accent-600/25 via-surface to-page" aria-hidden="true"><x-logo-mark class="h-12 w-auto text-accent-600/50" /></div>
                        @endif
                        <div class="flex flex-1 flex-col p-4">
                            <p class="text-xs font-medium text-accent-600">{{ $a->category }}</p>
                            <h2 class="mt-1 text-xl leading-snug group-hover:text-accent-600">{{ $a->title }}</h2>
                            @if ($a->excerpt)<p class="mt-2 line-clamp-3 text-sm text-muted">{{ $a->excerpt }}</p>@endif
                            <p class="mt-auto pt-3 text-xs text-muted">{{ $a->published_at->format('j F Y') }}</p>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $articles->links() }}</div>
    @endif
</x-layouts.app>
