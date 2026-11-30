@props(['song'])
@php
    $meanings = \App\Models\SongMeaning::where('song_id', $song->id)->where('status', 'approved')
        ->orderByDesc('by_artist')->latest('id')->limit(3)->get();
    $field = 'w-full rounded-xl border border-line bg-page px-4 py-3 text-base placeholder:text-muted focus:border-accent-600 focus:outline-none focus:ring-2 focus:ring-accent-600/30';
@endphp
<section id="meaning" class="mt-10" aria-labelledby="meaning-heading">
    <h2 id="meaning-heading" class="mt-1">What does this song mean?</h2>

    @if (session('meaning_status'))
        <p class="mt-3 rounded-xl border border-accent-600/30 bg-surface p-3 text-sm" role="status">{{ session('meaning_status') }}</p>
    @endif

    @foreach ($meanings as $m)
        <article class="mt-4 rounded-2xl border {{ $m->by_artist ? 'border-accent-600/50' : 'border-line' }} bg-surface p-5">
            @if ($m->by_artist)
                <p class="mb-2 inline-flex items-center gap-1 rounded-full bg-accent-600 px-2.5 py-0.5 text-xs font-semibold text-on-accent"><svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>Explained by the artist</p>
            @else
                <p class="mb-2 text-xs text-muted">Community meaning, reviewed by an editor</p>
            @endif
            <p class="whitespace-pre-line break-words font-serif text-lg leading-relaxed">{{ $m->body }}</p>
        </article>
    @endforeach

    @if ($meanings->isEmpty())
        <p class="mt-3 text-muted">Nobody has explained this song yet. Know the story behind it?</p>
    @endif

    @auth
        <form method="post" action="{{ route('meanings.store', $song->slug) }}" class="mt-4 space-y-3 rounded-2xl border border-line bg-surface p-4 sm:p-5">
            @csrf
            <label for="m-body" class="font-medium">Explain this song</label>
            <textarea id="m-body" name="body" rows="4" maxlength="2000" required placeholder="What is the song about? What do the lines and the story mean?" class="{{ $field }}">{{ old('body') }}</textarea>
            @error('body') <p class="text-sm text-red-500">{{ $message }}</p> @enderror
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-muted">An editor reviews every meaning before it appears. Artists who manage this profile publish instantly.</p>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-xl bg-accent-600 px-6 font-semibold text-on-accent hover:bg-accent-700">Suggest a meaning</button>
            </div>
        </form>
    @else
        <p class="mt-3 text-sm"><a href="{{ route('login') }}" class="font-medium text-accent-600 underline">Log in</a> to suggest a meaning.</p>
    @endauth
</section>
