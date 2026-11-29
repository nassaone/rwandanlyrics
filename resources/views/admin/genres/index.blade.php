<x-admin-layout title="Genres">
    <h1 class="text-2xl font-semibold">Genres</h1>
    <form method="POST" action="{{ route('admin.genres.store') }}" class="mt-4 space-y-4 rounded-md border border-line p-4">
        @csrf
        <h2 class="font-semibold">Add a genre</h2>
        <x-field name="name" label="Name" required />
        <x-textarea name="description" label="Description (optional)" rows="2" />
        <x-button type="submit">Add genre</x-button>
    </form>
    @if (session('status'))
        <div class="mt-4 rounded-md border border-line bg-accent-50 p-3 text-sm">{{ session('status') }}</div>
    @endif
    @if ($suggestions->isNotEmpty())
        <div class="mt-4 rounded-md border border-line bg-surface p-4">
            <h2 class="font-semibold">Possible duplicates</h2>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach ($suggestions as $group)
                    <li>{{ $group->map(fn ($g) => $g->name.' ('.$g->songs_count.')')->join(' / ') }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form method="POST" action="{{ route('admin.genres.merge') }}" class="mt-4 space-y-3 rounded-md border border-line p-4"
          onsubmit="return confirm('Merge the first genre into the second? The first genre is deleted and its old page redirects to the second.')">
        @csrf
        <h2 class="font-semibold">Merge two genres</h2>
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="source_id" class="block text-sm font-medium">Merge this genre (it will be deleted)</label>
                <select id="source_id" name="source_id" required class="mt-1 block min-h-11 rounded-md border border-line bg-page px-3 py-2">
                    <option value="">Choose a genre</option>
                    @foreach ($all as $g)<option value="{{ $g->id }}">{{ $g->name }} ({{ $g->songs_count }})</option>@endforeach
                </select>
            </div>
            <div>
                <label for="target_id" class="block text-sm font-medium">Into this genre (it stays)</label>
                <select id="target_id" name="target_id" required class="mt-1 block min-h-11 rounded-md border border-line bg-page px-3 py-2">
                    <option value="">Choose a genre</option>
                    @foreach ($all as $g)<option value="{{ $g->id }}">{{ $g->name }} ({{ $g->songs_count }})</option>@endforeach
                </select>
            </div>
            <x-button type="submit">Merge genres</x-button>
        </div>
        @error('target_id')<p class="text-sm font-medium" role="alert">{{ $message }}</p>@enderror
        @error('source_id')<p class="text-sm font-medium" role="alert">{{ $message }}</p>@enderror
    </form>
    <ul class="mt-6 divide-y divide-line rounded-md border border-line">
        @forelse ($genres as $genre)
            <li class="flex items-center justify-between gap-2 p-3">
                <a href="{{ route('admin.genres.edit', $genre) }}" class="font-medium hover:text-accent-600">{{ $genre->name }}</a>
                <span class="text-sm text-muted">{{ $genre->songs_count }} song(s)</span>
            </li>
        @empty
            <li class="p-3 text-muted">No genres yet.</li>
        @endforelse
    </ul>
    <div class="mt-6">{{ $genres->links() }}</div>
</x-admin-layout>
