<div x-data="{
        items: [],
        async init() {
            let slugs = [];
            try { slugs = JSON.parse(localStorage.getItem('vvn:requests') || '[]'); } catch (e) {}
            if (! slugs.length) return;
            try {
                const res = await fetch(@js(route('lyrics.request.ready')) + '?slugs=' + encodeURIComponent(slugs.join(',')));
                if (res.ok) this.items = await res.json();
            } catch (e) {}
        },
        done(slug) {
            try {
                const list = JSON.parse(localStorage.getItem('vvn:requests') || '[]').filter((s) => s !== slug);
                localStorage.setItem('vvn:requests', JSON.stringify(list));
            } catch (e) {}
            this.items = this.items.filter((i) => i.slug !== slug);
        },
        dismissAll() { this.items.slice().forEach((i) => this.done(i.slug)); }
     }"
     x-show="items.length" style="display: none;" class="mb-4 rounded-2xl border border-accent-600/50 bg-surface p-4" role="status">
    <div class="flex items-start justify-between gap-3">
        <p class="font-semibold">Lyrics you asked for are now available</p>
        <button type="button" @click="dismissAll()" class="shrink-0 text-sm text-muted hover:text-ink" aria-label="Dismiss">Dismiss</button>
    </div>
    <ul class="mt-2 space-y-1">
        <template x-for="i in items" :key="i.slug">
            <li><a :href="i.url" @click="done(i.slug)" class="font-medium text-accent-600 hover:underline"><span x-text="i.title"></span></a> <span class="text-sm text-muted" x-text="i.artist"></span></li>
        </template>
    </ul>
</div>
