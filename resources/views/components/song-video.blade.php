@props(['song'])
<section aria-label="Video" x-data="{ playing: false }"
         class="overflow-hidden rounded-2xl border border-accent-600/25 bg-surface shadow-xl shadow-black/20">
    <div class="relative aspect-video bg-black">
        <template x-if="playing">
            <iframe class="absolute inset-0 size-full" src="https://www.youtube-nocookie.com/embed/{{ $song->youtube_id }}?rel=0&autoplay=1" title="{{ $song->title }} on YouTube" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
        </template>
        <button type="button" x-show="! playing" @click="playing = true" aria-label="Play the video of {{ $song->title }}"
                class="group absolute inset-0 block size-full">
            <img src="https://i.ytimg.com/vi/{{ $song->youtube_id }}/hqdefault.jpg" alt="" loading="lazy" class="size-full object-cover opacity-90 transition group-hover:opacity-100">
            <span class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/20" aria-hidden="true"></span>
            <span class="absolute left-1/2 top-1/2 grid size-16 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-accent-600 text-on-accent shadow-2xl shadow-black/50 ring-8 ring-accent-600/25 transition group-hover:scale-110 sm:size-20">
                <svg class="ml-1 size-7 sm:size-9" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
            </span>
        </button>
    </div>
    <div class="flex items-center justify-between gap-3 border-t border-line px-4 py-3">
        <p class="min-w-0 truncate text-sm text-muted">Official video</p>
        <a href="{{ \App\Support\YouTube::watchUrl($song->youtube_id) }}" target="_blank" rel="noopener noreferrer"
           class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-full border border-line bg-page px-4 text-sm font-semibold transition-colors hover:border-accent-600/60 hover:text-accent-600">
            <svg class="size-5 text-[#ff0033]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2C.5 9.1.5 12 .5 12s0 2.9.5 4.8a3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1c.5-1.9.5-4.8.5-4.8s0-2.9-.5-4.8zM9.7 15.1V8.9l5.8 3.1-5.8 3.1z"/></svg>
            Watch on YouTube
        </a>
    </div>
</section>
