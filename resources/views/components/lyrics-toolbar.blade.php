@props(['song', 'artists' => '', 'body' => null])
@php
    $payload = $song->title.($artists ? ' - '.$artists : '')."\n\n".trim((string) $body)."\n\nLyrics from ".config('app.name').': '.url()->current();
    $filename = (\Illuminate\Support\Str::slug($song->title.' '.$artists) ?: 'lyrics').'.txt';
    $cell = 'flex min-h-12 items-center justify-center gap-2 text-sm font-medium transition-colors hover:bg-page';
@endphp
<div class="grid {{ $body ? 'grid-cols-3' : 'grid-cols-1' }} divide-x divide-line rounded-2xl border border-line bg-surface" data-lyrics-toolbar
     x-data="{
        copied: false,
        text: @js($payload),
        async copy() {
            try {
                await navigator.clipboard.writeText(this.text);
            } catch (e) {
                const box = document.createElement('textarea');
                box.value = this.text;
                document.body.appendChild(box);
                box.select();
                document.execCommand('copy');
                box.remove();
            }
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        },
        download() {
            const file = new Blob([this.text], { type: 'text/plain;charset=utf-8' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(file);
            link.download = @js($filename);
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        },
     }">
    <x-share :title="$song->title" :text="'Lyrics of '.$song->title.($artists ? ' by '.$artists : '').' on '.config('app.name')" :flat="true" :radius="$body ? 'rounded-l-2xl' : 'rounded-2xl'" />

    @if ($body)
        <button type="button" @click="copy()" class="{{ $cell }}">
            <svg width="18" height="18" class="size-[18px] text-accent-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></svg>
            <span x-show="! copied">Copy</span>
            <span x-show="copied" style="display: none;" class="text-accent-600" role="status">Copied</span>
        </button>
        <button type="button" @click="download()" class="{{ $cell }} rounded-r-2xl">
            <svg width="18" height="18" class="size-[18px] text-accent-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7 11l5 5 5-5"/><path d="M5 21h14"/></svg>
            Download
        </button>
    @endif
</div>
