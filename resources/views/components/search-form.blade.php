<form action="{{ url('/search') }}" method="GET" role="search" class="flex gap-2"
      x-data="{
        q: @js((string) request('q', '')),
        open: false,
        items: { songs: [], artists: [] },
        timer: null,
        suggest() {
            clearTimeout(this.timer);
            const term = this.q.trim();
            if (term.length < 2) { this.open = false; return; }
            this.timer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ url('/search/suggest') }}?q=' + encodeURIComponent(term), { headers: { 'Accept': 'application/json' } });
                    if (! res.ok) return;
                    this.items = await res.json();
                    this.open = (this.items.songs.length + this.items.artists.length) > 0;
                } catch (e) {}
            }, 200);
        },
      }"
      @keydown.escape="open = false" @click.outside="open = false">
    <label for="q" class="sr-only">Search songs, artists, albums</label>
    <div class="relative min-w-0 flex-1">
        <svg width="20" height="20" class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-accent-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input id="q" x-ref="input" name="q" type="search" maxlength="100" value="{{ request('q') }}" placeholder="Search songs, artists, albums"
               autocomplete="off" enterkeyhint="search" x-model="q" @input="suggest()" @focus="suggest()"
               class="w-full min-w-0 min-h-12 rounded-2xl border-2 border-line bg-page py-2.5 pl-11 pr-11 text-base shadow-sm transition placeholder:text-muted focus:border-accent-600 focus:outline-none focus:ring-4 focus:ring-accent-600/20">
        <button type="button" x-show="q.length" style="display: none;" @click="q = ''; open = false; $refs.input.focus()" aria-label="Clear search"
                class="absolute right-2 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-full text-muted hover:bg-surface hover:text-ink">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
        <div x-show="open" style="display: none;" class="absolute left-0 right-0 z-30 mt-2 overflow-hidden rounded-2xl border border-accent-600/30 bg-page shadow-2xl shadow-black/40">
            <template x-for="song in items.songs" :key="song.url">
                <a :href="song.url" class="flex flex-col px-4 py-3 hover:bg-surface">
                    <span class="font-medium text-ink" x-text="song.title"></span>
                    <span class="text-sm text-muted" x-text="song.artist"></span>
                </a>
            </template>
            <template x-for="artist in items.artists" :key="artist.url">
                <a :href="artist.url" class="flex items-center justify-between border-t border-line px-4 py-3 hover:bg-surface">
                    <span class="font-medium text-ink" x-text="artist.name"></span>
                    <span class="text-sm text-accent-600">Artist</span>
                </a>
            </template>
        </div>
    </div>
    <button type="submit" class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-2xl bg-accent-600 px-4 font-semibold text-on-accent hover:bg-accent-700 sm:px-6">
        <svg width="20" height="20" class="size-5 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <span class="sr-only sm:not-sr-only">Search</span>
    </button>
</form>
