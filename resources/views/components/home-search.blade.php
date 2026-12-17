<div class="w-full">
    <form method="GET" action="{{ route('search') }}" role="search"
          @keydown.escape="open = false" @click.outside="open = false"
          @scroll.window.passive="open && place()" @resize.window="open && place()"
          x-data="{
              q: @js((string) request('q', '')),
              open: false, items: { songs: [], artists: [] }, timer: null, top: '0px', left: '0px', width: '0px',
              supported: false, listening: false, rec: null,
              place() {
                  const r = this.$refs.box.getBoundingClientRect();
                  this.top = (r.bottom + 8) + 'px'; this.left = r.left + 'px'; this.width = r.width + 'px';
              },
              suggest() {
                  clearTimeout(this.timer);
                  const term = this.q.trim();
                  if (term.length < 2) { this.open = false; return; }
                  this.timer = setTimeout(async () => {
                      try {
                          const res = await fetch('{{ url('/search/suggest') }}?q=' + encodeURIComponent(term), { headers: { 'Accept': 'application/json' } });
                          if (! res.ok) return;
                          this.items = await res.json();
                          this.place();
                          this.open = (this.items.songs.length + this.items.artists.length) > 0;
                      } catch (e) {}
                  }, 200);
              },
              init() {
                  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
                  this.supported = !!SR;
                  if (!SR) return;
                  this.rec = new SR();
                  this.rec.lang = 'en-US';
                  this.rec.interimResults = false;
                  this.rec.onresult = (e) => { this.q = e.results[0][0].transcript; this.$refs.q.value = this.q; this.$el.submit(); };
                  this.rec.onend = () => { this.listening = false; };
                  this.rec.onerror = () => { this.listening = false; };
              },
              listen() {
                  if (!this.rec) return;
                  this.listening = true;
                  try { this.rec.start(); } catch (e) { this.listening = false; }
              }
          }">
        <label for="home-q" class="sr-only">Search songs, artists and albums</label>
        <div x-ref="box" class="flex items-center gap-1 rounded-2xl border-2 border-accent-600/50 bg-page p-1.5 shadow-lg shadow-black/30 transition focus-within:border-accent-600 focus-within:ring-4 focus-within:ring-accent-600/20">
            <svg class="ml-2 size-6 shrink-0 text-accent-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input id="home-q" x-ref="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search songs, artists, albums" autocomplete="off" enterkeyhint="search"
                   x-model="q" @input="suggest()" @focus="suggest()"
                   class="min-w-0 flex-1 border-0 bg-transparent px-2 py-3 text-base shadow-none outline-none ring-0 placeholder:text-muted focus:border-0 focus:outline-none focus:ring-0 sm:text-lg">
            <button type="button" hidden x-bind:hidden="!supported" @click="listen()"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl text-muted hover:text-accent-600"
                    :class="listening ? 'animate-pulse text-accent-600' : ''" aria-label="Search by voice">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
            </button>
            <button type="submit" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-accent-600 px-5 font-semibold text-on-accent hover:bg-accent-700">Search</button>
        </div>

        {{-- Fixed position so the hero's rounded, clipped edge cannot cut the list off. --}}
        <div x-show="open" style="display: none;" :style="{ top: top, left: left, width: width }"
             class="fixed z-50 max-h-[60vh] overflow-y-auto rounded-2xl border border-accent-600/30 bg-page shadow-2xl shadow-black/50">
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
    </form>

@php
    // Top genres by visible songs, cached for an hour. Never breaks the page if the query fails.
    try {
        $genreChips = \Illuminate\Support\Facades\Cache::remember('home.genre_chips', 3600, function () {
            return \App\Models\Genre::query()
                ->withCount(['songs' => fn ($q) => $q->publiclyVisible()])
                ->orderByDesc('songs_count')->limit(5)->get()
                ->filter(fn ($g) => $g->songs_count > 0)
                ->mapWithKeys(fn ($g) => [$g->name => $g->slug])->all();
        });
    } catch (\Throwable $e) {
        $genreChips = [];
    }
    $chips = ['Trending' => route('songs.index', ['sort' => 'trending']), 'Charts' => route('charts.index'), 'A to Z' => route('lyrics.az')];
    foreach ($genreChips as $name => $slug) {
        $chips[$name] = route('songs.index', ['genre' => $slug]);
    }
    $chips += [
        'Browse all lyrics' => route('songs.index'),
        'Artists' => route('artists.index'),
        'Genres' => route('genres.index'),
        'Request a lyric' => route('lyrics.request'),
    ];
@endphp
    <nav aria-label="Quick search" class="-mx-1 mt-3 flex gap-2 overflow-x-auto px-1 pb-1 sm:flex-wrap sm:overflow-visible">
        @foreach ($chips as $label => $url)
            <a href="{{ $url }}" class="inline-flex min-h-10 shrink-0 items-center rounded-full border border-line bg-page px-4 text-sm font-medium transition-colors hover:border-accent-600/60 hover:text-accent-600">{{ $label }}</a>
        @endforeach
    </nav>
</div>
