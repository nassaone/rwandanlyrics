<x-layouts.app title="Saved songs" robots="noindex,follow">
    <x-breadcrumbs :items="['Home' => route('home'), 'Saved songs' => null]" />
    <h1 class="text-4xl sm:text-5xl">Saved songs</h1>
    <p class="mt-1 text-sm text-muted">Songs you saved with the heart button. They are kept on this phone or browser only.</p>

    <div class="mt-5"
         x-data="{
            state: 'loading', count: 0,
            async init() {
                let list = [];
                try { list = JSON.parse(localStorage.getItem('vvn:favorites') || '[]'); } catch (e) {}
                this.count = list.length;
                if (! list.length) { this.state = 'empty'; return; }
                try {
                    const res = await fetch(@js(route('favorites.songs')) + '?slugs=' + encodeURIComponent(list.join(',')));
                    this.$refs.list.innerHTML = await res.text();
                    this.state = 'ready';
                } catch (e) { this.state = 'error'; }
            },
            clearAll() {
                if (! confirm('Remove all saved songs from this device?')) return;
                try { localStorage.removeItem('vvn:favorites'); } catch (e) {}
                location.reload();
            }
         }">
        <p x-show="state === 'loading'" class="text-muted">Loading your saved songs...</p>
        <div x-show="state === 'empty'" style="display: none;" class="rounded-2xl border border-dashed border-line p-8 text-center">
            <p class="text-lg font-semibold">Nothing saved yet</p>
            <p class="mt-1 text-sm text-muted">Tap the heart on any song page to keep it here.</p>
            <a href="{{ route('songs.index') }}" class="mt-4 inline-flex min-h-11 items-center rounded-full bg-accent-600 px-6 font-semibold text-on-accent hover:bg-accent-700">Browse lyrics</a>
        </div>
        <p x-show="state === 'error'" style="display: none;" class="text-muted">Could not load your saved songs. Please try again.</p>
        <div x-ref="list"></div>
        <p x-show="state === 'ready'" style="display: none;" class="mt-6">
            <button type="button" @click="clearAll()" class="text-sm text-muted underline hover:text-ink">Remove all saved songs</button>
        </p>
    </div>
</x-layouts.app>
