@props(['title' => null, 'description' => null, 'robots' => 'index,follow', 'ogType' => 'website', 'searchBand' => true, 'ogImage' => null])
@php $pageDescription = trim($__env->yieldPushContent('seo_description')) ?: ($description ?: config('rwandanlyrics.default_description', 'Read Rwandan lyrics: songs, artists and albums, with authorized lyrics only.')); @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}{{ config('app.name') }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="{{ app(\App\Services\SettingsService::class)->bool('search_indexing') ? $robots : 'noindex,nofollow' }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=3" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon-96.png') }}?v=3" type="image/png" sizes="96x96">
    <link rel="icon" href="{{ asset('favicon.svg') }}?v=3" type="image/svg+xml" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=3">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="color-scheme" content="light dark">
    <script src="{{ asset('theme-init.js') }}"></script>
    <meta name="theme-color" content="#0c0d0c">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $title ?? config('app.name') }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage ?: asset('og-default.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ $ogImage ?: asset('og-default.png') }}">
    @stack('head')
    <x-site-code position="head" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
    <x-site-code position="body_start" />
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:p-3 focus:bg-page">Skip to content</a>
    @if ($banner = app(\App\Services\SettingsService::class)->value('maintenance_banner'))
        <div role="status" class="bg-sun px-4 py-2 text-center text-sm font-medium text-on-sun">{{ $banner }}</div>
    @endif
    <x-pro-bar />

    <header class="sticky top-0 z-30 border-b border-line bg-page/95 backdrop-blur" x-data="{ open: false }" @keydown.escape.window="open = false">
        <div class="flex h-1" aria-hidden="true"><span class="flex-1 bg-accent-600"></span><span class="flex-1 bg-sun"></span><span class="flex-1 bg-sky"></span></div>
        <div class="mx-auto max-w-5xl px-4 sm:px-6 h-14 flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="shrink-0 whitespace-nowrap font-display text-lg font-bold tracking-tight sm:text-2xl"><span class="inline-flex items-center gap-1.5 whitespace-nowrap sm:gap-2"><x-logo-mark class="h-5 w-auto shrink-0 text-accent-600 sm:h-6" />Vocal Vibes <span class="text-accent-600">Nation</span></span></a>
            <nav class="hidden md:flex items-center gap-6 text-sm font-medium" aria-label="Main">
                <x-nav-links />
            </nav>
            <div class="-mr-2 flex items-center">
                <x-quick-actions />
                <button type="button" onclick="rlToggleTheme()" class="inline-flex size-11 items-center justify-center rounded-lg hover:bg-surface" aria-label="Switch between light and dark theme" title="Switch theme">
                    <svg class="icon-moon size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
                    <svg class="icon-sun size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4l1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
                <button type="button" class="md:hidden inline-flex size-11 items-center justify-center rounded-lg hover:bg-surface" @click="open = !open" :aria-expanded="open" aria-label="Menu">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path x-show="!open" d="M4 6h16M4 12h16M4 18h16"/><path x-show="open" x-cloak d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            </div>
        </div>
        <nav x-show="open" x-cloak class="md:hidden border-t border-line bg-page px-4 py-3 text-base font-medium" aria-label="Mobile">
            <x-nav-links block />
        </nav>
    </header>

    @if ($searchBand)
    <div class="border-t border-line bg-surface">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 py-3"><x-search-form /></div>
    </div>
    @endif

    <main id="main" class="flex-1 mx-auto w-full max-w-5xl px-4 sm:px-6 py-6 sm:py-10">
        @if (session('status'))
            <x-alert type="success" class="mb-4">{{ session('status') }}</x-alert>
        @endif
        {{ $slot }}
    </main>

    @unless (request()->routeIs('home'))
        <x-discover />
    @endunless

    <footer class="border-t border-line bg-surface text-sm text-muted">
        <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
                <div>
                    <p class="font-display text-3xl font-semibold text-ink"><span class="inline-flex items-center gap-2"><x-logo-mark class="h-6 w-auto text-accent-600" />Vocal Vibes <span class="text-accent-600">Nation</span></span></p>
                    <p class="mt-2 max-w-xs">{{ config('rwandanlyrics.tagline', 'Rwandan and East African lyrics, artists and albums.') }}</p>
                    @php
                        $social = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'whatsapp' => 'WhatsApp'];
                        $settingsSvc = app(\App\Services\SettingsService::class);
                    @endphp
                    <ul class="mt-3 flex flex-wrap gap-x-4">
                        @foreach ($social as $k => $label)
                            @if ($url = $settingsSvc->value('social_'.$k))
                                <li><a href="{{ $url }}" rel="noopener noreferrer me" class="inline-flex min-h-11 items-center hover:text-accent-600">{{ $label }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
                <nav aria-label="Explore">
                    <h2 class="font-sans text-sm font-semibold tracking-normal text-ink">Explore</h2>
                    <ul class="mt-3 space-y-1">
                        <li><a href="{{ route('songs.index') }}" class="inline-block py-1.5 hover:text-accent-600">Lyrics</a></li>
                        <li><a href="{{ route('artists.index') }}" class="inline-block py-1.5 hover:text-accent-600">Artists</a></li>
                        <li><a href="{{ route('albums.index') }}" class="inline-block py-1.5 hover:text-accent-600">Albums</a></li>
                        <li><a href="{{ route('genres.index') }}" class="inline-block py-1.5 hover:text-accent-600">Genres</a></li>
                        <li><a href="{{ route('lyrics.az') }}" class="inline-block py-1.5 hover:text-accent-600">Lyrics A to Z</a></li>
                        <li><a href="{{ route('news.index') }}" class="inline-block py-1.5 hover:text-accent-600">News</a></li>
                    </ul>
                </nav>
                <nav aria-label="For artists">
                    <h2 class="font-sans text-sm font-semibold tracking-normal text-ink">For artists</h2>
                    <ul class="mt-3 space-y-1">
                        <li><a href="{{ route('pro.index') }}" class="inline-block py-1.5 hover:text-accent-600">Vocal Vibes Nation Pro</a></li>
                        <li><a href="{{ route('lyrics.request') }}" class="inline-block py-1.5 hover:text-accent-600">Request a lyric</a></li>
                        <li><a href="{{ route('contribute.create') }}" class="inline-block py-1.5 hover:text-accent-600">Add lyrics</a></li>
                    </ul>
                </nav>
                <nav aria-label="Legal">
                    <h2 class="font-sans text-sm font-semibold tracking-normal text-ink">Legal</h2>
                    <ul class="mt-3 space-y-1">
                        <li><a href="{{ route('legal.privacy') }}" class="inline-block py-1.5 hover:text-accent-600">Privacy</a></li>
                        <li><a href="{{ route('legal.copyright') }}" class="inline-block py-1.5 hover:text-accent-600">Copyright policy</a></li>
                        <li><a href="{{ route('legal.takedown') }}" class="inline-block py-1.5 hover:text-accent-600">Takedown requests</a></li>
                        <li><a href="{{ route('legal.corrections') }}" class="inline-block py-1.5 hover:text-accent-600">Report an error</a></li>
                    </ul>
                </nav>
            </div>
            <p class="mt-10 border-t border-line pt-6">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </div>
    </footer>
    <x-site-code position="body_end" />
</body>
</html>
