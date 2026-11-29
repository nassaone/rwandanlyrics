<x-admin-layout title="Lyric requests">
    <div class="space-y-8">
        <h1 class="text-2xl font-bold">Lyric requests</h1>

        @if (session('status'))
            <div class="rounded-lg border border-line bg-accent-50 p-4 text-sm">{{ session('status') }}</div>
        @endif

        <section aria-labelledby="top-heading">
            <h2 id="top-heading" class="text-lg font-semibold">Most requested songs</h2>
            <p class="text-sm text-muted">Each visitor counts once per song. Add lyrics to the top of this list first.</p>
            <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
                @forelse ($top as $row)
                    @php($song = $songs[$row->song_id] ?? null)
                    @continue(! $song)
                    <li class="flex flex-wrap items-center justify-between gap-3 p-3">
                        <div class="min-w-0">
                            <p class="font-medium">{{ $song->title }}</p>
                            <p class="text-sm text-muted">{{ $song->artists->pluck('name')->join(', ') }} · last request {{ \Illuminate\Support\Carbon::parse($row->latest)->diffForHumans() }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full bg-accent-100 px-3 py-0.5 text-sm font-medium text-accent-700">{{ $row->total }} {{ \Illuminate\Support\Str::plural('request', $row->total) }}</span>
                            @if ($song->currentLyric)<span class="text-sm text-muted">Has lyrics</span>@endif
                            <a href="{{ route('admin.songs.edit', $song) }}" class="text-sm text-accent-600 hover:underline">{{ $song->currentLyric ? 'Edit' : 'Add lyrics' }}</a>
                        </div>
                    </li>
                @empty
                    <li class="p-4 text-sm text-muted">No requests yet.</li>
                @endforelse
            </ul>
        </section>

        <section aria-labelledby="new-heading">
            <h2 id="new-heading" class="text-lg font-semibold">Songs people asked for that are not on the site</h2>
            <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
                @forelse ($new as $r)
                    <li class="flex flex-wrap items-center justify-between gap-3 p-3">
                        <div class="min-w-0">
                            <p class="font-medium">{{ $r->title }} <span class="font-normal text-muted">by {{ $r->artist_name }}</span></p>
                            <p class="text-sm text-muted">{{ $r->created_at->diffForHumans() }}@if ($r->link) · <a href="{{ $r->link }}" target="_blank" rel="noopener nofollow" class="text-accent-600 hover:underline">link</a>@endif</p>
                        </div>
                        <form method="post" action="{{ route('admin.lyric-requests.destroy', $r) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="min-h-9 rounded-md border border-line px-3 text-sm hover:bg-page">Dismiss</button>
                        </form>
                    </li>
                @empty
                    <li class="p-4 text-sm text-muted">Nothing here.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-admin-layout>
