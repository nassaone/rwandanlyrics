@unless (request()->routeIs('pro.*') || \App\Support\ProAccess::ownsArtist())
    <div data-pro-bar x-data="{ show: (() => { try { return localStorage.getItem('vvn-pro-bar') !== '1'; } catch (e) { return true; } })() }" x-show="show" x-cloak class="bg-ink text-page">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-2 text-sm sm:px-6">
            <p class="min-w-0"><span class="font-semibold">Vocal Vibes Nation Pro</span> is free for artists. <a href="{{ route('pro.index') }}" class="font-semibold underline underline-offset-2">Claim your profile</a></p>
            <button type="button" class="-mr-2 inline-flex size-8 shrink-0 items-center justify-center rounded hover:bg-page/10" aria-label="Dismiss this notice" @click="show = false; try { localStorage.setItem('vvn-pro-bar', '1'); } catch (e) {}">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>
@endunless
