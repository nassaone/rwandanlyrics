@props(['song'])
<button type="button" data-favorite
        x-data="{
            saved: false, key: 'vvn:favorites', slug: @js($song->slug),
            read() { try { return JSON.parse(localStorage.getItem(this.key) || '[]'); } catch (e) { return []; } },
            init() { this.saved = this.read().includes(this.slug); },
            toggle() {
                let list = this.read();
                list = list.includes(this.slug) ? list.filter((s) => s !== this.slug) : [this.slug, ...list].slice(0, 200);
                try { localStorage.setItem(this.key, JSON.stringify(list)); } catch (e) {}
                this.saved = list.includes(this.slug);
            }
        }"
        @click="toggle()" :aria-pressed="saved"
        :class="saved ? 'border-accent-600 bg-accent-600/15 text-accent-600' : 'border-line text-ink hover:border-accent-600/60'"
        class="inline-flex min-h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border px-3.5 text-sm font-medium transition-colors">
    <svg width="18" height="18" class="size-[18px]" viewBox="0 0 24 24" :fill="saved ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-4.6-9.3-9.2C1.3 8.9 2.7 5.5 6 5.1c1.9-.2 3.5.7 4.5 2.1l1.5 2 1.5-2c1-1.4 2.6-2.3 4.5-2.1 3.3.4 4.7 3.8 3.3 6.7C19 16.4 12 21 12 21z"/></svg>
    <span x-text="saved ? 'Saved' : 'Save'">Save</span>
</button>
