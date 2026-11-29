@php($owner = \App\Support\ProAccess::ownsArtist())
<div class="sm:relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
    <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg hover:bg-surface" @click="open = !open" :aria-expanded="open" aria-haspopup="true" aria-label="Quick actions" title="Quick actions">
        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
    </button>
    <div x-show="open" x-cloak x-transition.opacity.duration.100ms class="absolute left-4 right-4 top-full z-40 mt-1 rounded-xl border border-line bg-page p-1 shadow-lg sm:left-auto sm:right-0 sm:w-72" role="menu">
        @foreach (array_filter([
            ['Request a lyric', 'Ask for a song we do not have yet', route('lyrics.request'), true],
            ['Add lyrics', 'Share the words you know', route('contribute.create'), true],
            $owner
                ? ['Artist dashboard', 'Stats, profile and songs', route('pro.dashboard'), true]
                : ['Claim your artist profile', 'Free with Vocal Vibes Nation Pro', route('pro.index'), true],
            auth()->check() && auth()->user()->atLeast(\App\Enums\Role::Editor)
                ? ['New song', 'Admin: add a song', route('admin.songs.create'), true]
                : null,
        ]) as [$label, $hint, $href])
            <a href="{{ $href }}" role="menuitem" class="block rounded-lg px-3 py-2.5 hover:bg-surface">
                <span class="block text-sm font-medium">{{ $label }}</span>
                <span class="block text-xs text-muted">{{ $hint }}</span>
            </a>
        @endforeach
    </div>
</div>
