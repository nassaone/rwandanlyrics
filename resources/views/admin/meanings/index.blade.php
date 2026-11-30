<x-admin-layout title="Song meanings">
    <div class="space-y-8">
        <h1 class="text-2xl font-bold">Song meanings</h1>
        @if (session('status'))<div class="rounded-lg border border-line bg-accent-50 p-4 text-sm">{{ session('status') }}</div>@endif

        @foreach ([['Waiting for review', $pending, true], ['Published', $approved, false]] as [$heading, $list, $needs])
            <section>
                <h2 class="text-lg font-semibold">{{ $heading }}</h2>
                <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
                    @forelse ($list as $m)
                        <li class="p-3">
                            <p class="text-sm text-muted">For <a href="{{ route('songs.show', $m->song->slug) }}#meaning" class="text-accent-600 hover:underline">{{ $m->song->title }}</a> · {{ $m->created_at->diffForHumans() }}@if ($m->by_artist) · by the artist @endif</p>
                            <p class="mt-1 whitespace-pre-line break-words">{{ $m->body }}</p>
                            <div class="mt-2 flex gap-2">
                                @if ($needs)
                                    <form method="post" action="{{ route('admin.meanings.approve', $m) }}">@csrf<button class="min-h-9 rounded-md bg-accent-600 px-3 text-sm font-medium text-on-accent">Publish</button></form>
                                @endif
                                <form method="post" action="{{ route('admin.meanings.destroy', $m) }}">@csrf @method('DELETE')<button class="min-h-9 rounded-md border border-line px-3 text-sm hover:bg-page">{{ $needs ? 'Reject' : 'Remove' }}</button></form>
                            </div>
                        </li>
                    @empty
                        <li class="p-4 text-sm text-muted">Nothing here.</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
</x-admin-layout>
