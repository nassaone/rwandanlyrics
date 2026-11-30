<x-admin-layout title="Comments">
    <div class="space-y-8">
        <h1 class="text-2xl font-bold">Comments</h1>
        @if (session('status'))<div class="rounded-lg border border-line bg-accent-50 p-4 text-sm">{{ session('status') }}</div>@endif

        @foreach ([['Needs review (reported or waiting)', $review, true], ['Latest visible comments', $latest, false]] as [$heading, $list, $needs])
            <section>
                <h2 class="text-lg font-semibold">{{ $heading }}</h2>
                <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
                    @forelse ($list as $c)
                        <li class="p-3">
                            <p class="text-sm text-muted">{{ $c->name }} on <a href="{{ route('songs.show', $c->song->slug) }}#comments" class="text-accent-600 hover:underline">{{ $c->song->title }}</a> · {{ $c->created_at->diffForHumans() }} · {{ $c->status }}@if ($c->reports) · {{ $c->reports }} {{ \Illuminate\Support\Str::plural('report', $c->reports) }}@endif</p>
                            <p class="mt-1 whitespace-pre-line break-words">{{ $c->body }}</p>
                            <div class="mt-2 flex gap-2">
                                @if ($needs)
                                    <form method="post" action="{{ route('admin.comments.approve', $c) }}">@csrf<button class="min-h-9 rounded-md border border-line px-3 text-sm hover:bg-page">Approve</button></form>
                                @endif
                                <form method="post" action="{{ route('admin.comments.destroy', $c) }}">@csrf @method('DELETE')<button class="min-h-9 rounded-md border border-line px-3 text-sm hover:bg-page">Delete</button></form>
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
