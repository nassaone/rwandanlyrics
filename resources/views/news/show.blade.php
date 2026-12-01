@php
    $desc = $article->seo_description ?: ($article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->body), 155));
    $schema = [
        '@context' => 'https://schema.org', '@type' => 'NewsArticle',
        'headline' => \Illuminate\Support\Str::limit($article->title, 110, ''),
        'description' => $desc,
        'mainEntityOfPage' => route('news.show', $article->slug),
        'datePublished' => optional($article->published_at)->toAtomString(),
        'dateModified' => $article->updated_at->toAtomString(),
        'author' => ['@type' => 'Person', 'name' => $article->author_name ?: config('app.name')],
        'publisher' => ['@type' => 'Organization', 'name' => config('app.name'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('icon-512.png')]],
    ];
    if ($article->coverUrl()) { $schema['image'] = [$article->coverUrl()]; }
@endphp
<x-layouts.app :title="$article->seo_title ?: $article->title" :description="$desc"
    :robots="($preview || $article->noindex) ? 'noindex,follow' : 'index,follow'" og-type="article" :og-image="$article->coverUrl()">
    @push('head')
        <x-json-ld :data="$schema" />
    @endpush
    <x-breadcrumbs :items="['Home' => route('home'), 'News' => route('news.index'), $article->title => null]" />

    @if ($preview)
        <p class="mt-3 rounded-xl border border-sun/60 bg-surface p-3 text-sm" role="status">Preview. This article is not public yet.</p>
    @endif

    <article class="mx-auto mt-4 max-w-3xl">
        <header>
            <a href="{{ route('news.index', ['category' => $article->category]) }}" class="text-sm font-medium text-accent-600 hover:underline">{{ $article->category }}</a>
            <h1 class="mt-2 text-4xl leading-tight sm:text-5xl">{{ $article->title }}</h1>
            @if ($article->excerpt)<p class="mt-3 text-lg text-muted">{{ $article->excerpt }}</p>@endif
            <p class="mt-3 text-sm text-muted">By {{ $article->author_name ?: config('app.name') }} · <time datetime="{{ optional($article->published_at)->toDateString() }}">{{ optional($article->published_at)->format('j F Y') ?? 'Not published' }}</time> · {{ $article->readingMinutes() }} min read</p>
        </header>

        @if ($article->coverUrl())
            <figure class="mt-6"><img src="{{ $article->coverUrl() }}" alt="{{ $article->cover_alt }}" class="w-full rounded-2xl"></figure>
        @endif

        <div class="news-body mt-6">{!! $article->html() !!}</div>

        <div class="mt-6"><x-share :title="$article->title" :text="$article->title.' on '.config('app.name')" /></div>

        @if ($songs->isNotEmpty())
            <section class="mt-10" aria-labelledby="songs-in-article">
                <h2 id="songs-in-article" class="mt-1">Lyrics mentioned</h2>
                <ul class="mt-2">@foreach ($songs as $s)<x-song-row :song="$s" />@endforeach</ul>
            </section>
        @endif

        @if ($artists->isNotEmpty())
            <section class="mt-10" aria-labelledby="artists-in-article">
                <h2 id="artists-in-article" class="mt-1">Artists in this story</h2>
                <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ($artists as $a)
                        <li><a href="{{ route('artists.show', $a->slug) }}" class="flex items-center gap-3 rounded-2xl border border-line bg-surface p-3 hover:border-accent-600/60"><x-avatar :media="$a->image" :name="$a->name" size="size-10" /><span class="min-w-0 font-medium">{{ $a->name }}</span></a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </article>

    @if ($more->isNotEmpty())
        <section class="mx-auto mt-12 max-w-3xl" aria-labelledby="more-news">
            <h2 id="more-news" class="mt-1">More news</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($more as $m)
                    <li><a href="{{ route('news.show', $m->slug) }}" class="block rounded-2xl border border-line bg-surface p-4 hover:border-accent-600/60"><span class="text-xs text-accent-600">{{ $m->category }}</span><span class="block font-display text-xl">{{ $m->title }}</span></a></li>
                @endforeach
            </ul>
            <p class="mt-3 text-sm"><a href="{{ route('news.index') }}" class="font-medium text-accent-600 hover:underline">All news</a></p>
        </section>
    @endif
</x-layouts.app>
