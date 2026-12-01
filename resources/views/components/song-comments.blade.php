@props(['song', 'comments' => null])
@php
    $comments ??= \App\Models\SongComment::where('song_id', $song->id)->where('status', 'visible')->latest('id')->limit(50)->get();
    $field = 'w-full rounded-xl border border-line bg-page px-4 py-3 text-base placeholder:text-muted focus:border-accent-600 focus:outline-none focus:ring-2 focus:ring-accent-600/30';
@endphp
<section id="comments" class="mt-10" aria-labelledby="comments-heading">
    <h2 id="comments-heading" class="mt-1">Comments @if ($comments->count() > 0)<span class="text-muted">({{ $comments->count() }})</span>@endif</h2>

    @if (session('comment_status'))
        <p class="mt-3 rounded-xl border border-accent-600/30 bg-surface p-3 text-sm" role="status">{{ session('comment_status') }}</p>
    @endif

    <form method="post" action="{{ route('comments.store', $song->slug) }}" class="mt-4 space-y-3 rounded-2xl border border-line bg-surface p-4 sm:p-5">
        @csrf
        <input type="hidden" name="t" value="{{ now()->timestamp }}">
        <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
            <label>Leave this empty <input type="text" name="company" tabindex="-1" autocomplete="off"></label>
        </div>
        <div>
            <label for="c-name" class="sr-only">Your name (optional)</label>
            <input id="c-name" name="name" value="{{ old('name') }}" maxlength="60" placeholder="Your name (optional)" class="{{ $field }}">
        </div>
        <div>
            <label for="c-body" class="sr-only">Your comment</label>
            <textarea id="c-body" name="body" rows="3" maxlength="1000" required placeholder="Share what this song means to you" class="{{ $field }}">{{ old('body') }}</textarea>
            @error('body') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted">Be kind. Links are not allowed.</p>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-xl bg-accent-600 px-6 font-semibold text-on-accent hover:bg-accent-700">Post comment</button>
        </div>
    </form>

    <ul class="mt-4 space-y-3">
        @forelse ($comments as $c)
            <li class="rounded-2xl border border-line bg-surface p-4">
                <div class="flex items-center gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-accent-600/20 font-display text-lg font-semibold text-accent-600" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ $c->name }}</p>
                        <p class="text-xs text-muted">{{ $c->created_at->diffForHumans() }}</p>
                    </div>
                    <form method="post" action="{{ route('comments.report', $c) }}">
                        @csrf
                        <button type="submit" class="min-h-9 rounded-lg px-2 text-xs text-muted hover:text-accent-600" aria-label="Report this comment">Report</button>
                    </form>
                </div>
                <p class="mt-3 whitespace-pre-line break-words">{{ $c->body }}</p>
            </li>
        @empty
            <li class="rounded-2xl border border-dashed border-line p-6 text-center text-sm text-muted">No comments yet. Be the first to share what this song means to you.</li>
        @endforelse
    </ul>
</section>
