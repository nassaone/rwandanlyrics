@php
    $items = \Illuminate\Support\Facades\Cache::remember('home.news', 600, fn () => \App\Models\NewsArticle::published()->where('noindex', false)
        ->latest('published_at')->limit(3)->get()->map(fn ($a) => [
            'title' => $a->title, 'slug' => $a->slug, 'excerpt' => $a->excerpt, 'category' => $a->category,
            'cover' => $a->coverUrl(), 'date' => $a->published_at->format('j F Y'),
        ])->all());
@endphp
@if ($items)
    <section class="mt-10" aria-labelledby="home-news">
        <div class="flex items-baseline justify-between gap-3">
            <h2 id="home-news" class="mt-1">Music news</h2>
            <a href="{{ route('news.index') }}" class="text-sm font-medium text-accent-600 hover:underline">All news</a>
        </div>
        <ul class="mt-3 grid gap-4 sm:grid-cols-3">
            @foreach ($items as $i)
                <li>
                    <a href="{{ route('news.show', $i['slug']) }}" class="group flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-surface transition-colors hover:border-accent-600/60">
                        @if ($i['cover'])
                            <img src="{{ $i['cover'] }}" alt="" loading="lazy" class="aspect-video w-full object-cover">
                        @else
                            <div class="grid aspect-video w-full place-items-center bg-gradient-to-br from-accent-600/25 via-surface to-page" aria-hidden="true"><x-logo-mark class="h-10 w-auto text-accent-600/50" /></div>
                        @endif
                        <div class="p-4">
                            <p class="text-xs font-medium text-accent-600">{{ $i['category'] }}</p>
                            <p class="mt-1 font-display text-xl leading-snug group-hover:text-accent-600">{{ $i['title'] }}</p>
                            <p class="mt-2 text-xs text-muted">{{ $i['date'] }}</p>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
