<x-layouts.app title="Request a lyric" description="Ask for the lyrics of a Rwandan or East African song that is not on Vocal Vibes Nation yet." robots="noindex,follow">
    <div class="max-w-xl">
        <x-lyrics-ready-banner />
        <h1 class="text-3xl font-bold">Request a lyric</h1>
        <p class="mt-2 text-muted">Tell us which song you are looking for. We use requests to decide which lyrics to add first.</p>

        @if (session('lyric_request'))
            <div class="mt-5 rounded-lg border border-line bg-accent-50 p-4 text-sm" role="status">{{ session('lyric_request') }}</div>
        @endif

        <form method="post" action="{{ route('lyrics.request.store') }}" class="mt-6 space-y-5 rounded-xl border border-line bg-surface p-5">
            @csrf
            <div class="hidden" aria-hidden="true"><label>Company <input name="company" tabindex="-1" autocomplete="off"></label></div>
            <div>
                <label for="title" class="block font-medium">Song title</label>
                <input id="title" name="title" value="{{ old('title') }}" required maxlength="200" class="mt-1 block min-h-11 w-full rounded-lg border border-line bg-page px-3 py-2">
                @error('title')<p class="mt-1 text-sm font-medium" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="artist_name" class="block font-medium">Artist</label>
                <input id="artist_name" name="artist_name" value="{{ old('artist_name') }}" required maxlength="200" class="mt-1 block min-h-11 w-full rounded-lg border border-line bg-page px-3 py-2">
                @error('artist_name')<p class="mt-1 text-sm font-medium" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="link" class="block font-medium">Link to the song <span class="font-normal text-muted">(optional, for example YouTube)</span></label>
                <input id="link" name="link" type="url" value="{{ old('link') }}" placeholder="https://" class="mt-1 block min-h-11 w-full rounded-lg border border-line bg-page px-3 py-2">
                @error('link')<p class="mt-1 text-sm font-medium" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-accent-600 px-6 font-medium text-on-accent hover:bg-accent-700">Send request</button>
        </form>

        <p class="mt-5 text-sm text-muted">Know the words yourself? <a href="{{ route('contribute.create') }}" class="text-accent-600 hover:underline">Add the lyrics</a> and your name is shown as the contributor.</p>
        @if ($recent->isNotEmpty())
            <section class="mt-10" aria-labelledby="added">
                <h2 id="added" class="text-2xl">Added because you asked</h2>
                <ul class="mt-2">
                    @foreach ($recent as $song)
                        <x-song-row :song="$song" />
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>
