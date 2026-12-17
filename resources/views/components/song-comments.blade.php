@props(['song', 'comments' => null])
@php
    $comments ??= \App\Models\SongComment::where('song_id', $song->id)->where('status', 'visible')->orderByRaw('pinned_at is null')->latest('id')->limit(100)->get();
    $isStaff = \App\Support\Staff::is(auth()->user());
    $top = $comments->whereNull('parent_id')->sortBy([
        fn ($a, $b) => ($b->pinned_at?->timestamp ?? 0) <=> ($a->pinned_at?->timestamp ?? 0),
        fn ($a, $b) => $b->id <=> $a->id,
    ])->values();
    $replies = $comments->whereNotNull('parent_id')->sortBy('id')->groupBy('parent_id');
    $field = 'w-full rounded-xl border border-line bg-page px-4 py-3 text-base placeholder:text-muted focus:border-accent-600 focus:outline-none focus:ring-2 focus:ring-accent-600/30';
    $verified = '<span class="inline-flex items-center gap-1 rounded-full bg-accent-600/15 px-2 py-0.5 text-xs font-semibold text-accent-600"><svg width="14" height="14" class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.4 2.2 3.2-.3 1.1 3 2.9 1.5-.9 3.1.9 3.1-2.9 1.5-1.1 3-3.2-.3L12 22l-2.4-2.2-3.2.3-1.1-3-2.9-1.5.9-3.1-.9-3.1 2.9-1.5 1.1-3 3.2.3L12 2zm-1.2 13.6l5-5-1.4-1.4-3.6 3.6-1.6-1.6-1.4 1.4 3 3z"/></svg>Verified</span>';
    $ghost = 'min-h-9 rounded-lg border border-line px-3 text-xs font-medium text-muted hover:border-accent-600/60 hover:text-accent-600';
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
        @if ($isStaff)
            <p class="flex flex-wrap items-center gap-2 text-sm">Posting as <strong>{{ auth()->user()->name }}</strong> {!! $verified !!}</p>
        @else
            <div>
                <label for="c-name" class="sr-only">Your name (optional)</label>
                <input id="c-name" name="name" value="{{ old('name') }}" maxlength="60" placeholder="Your name (optional)" class="{{ $field }}">
            </div>
        @endif
        <div>
            <label for="c-body" class="sr-only">Your comment</label>
            <textarea id="c-body" name="body" rows="3" maxlength="1000" required placeholder="Share what this song means to you" class="{{ $field }}">{{ old('body') }}</textarea>
            @error('body') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted">{{ $isStaff ? 'Links are allowed for you.' : 'Be kind. Links are not allowed.' }}</p>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-xl bg-accent-600 px-6 font-semibold text-on-accent hover:bg-accent-700">Post comment</button>
        </div>
    </form>

    <ul class="mt-4 space-y-3">
        @forelse ($top as $c)
            <li x-data="{ reply: false }" class="rounded-2xl border {{ $c->pinned_at ? 'border-accent-600/50' : 'border-line' }} bg-surface p-4">
                <div class="flex items-center gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-accent-600/20 font-display text-lg font-semibold text-accent-600" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-x-2 gap-y-1 font-medium"><span class="truncate">{{ $c->name }}</span>@if ($c->is_staff){!! $verified !!}@endif @if ($c->pinned_at)<span class="rounded-full border border-accent-600/40 px-2 py-0.5 text-xs font-medium text-accent-600">Pinned</span>@endif</p>
                        <p class="text-xs text-muted">{{ $c->created_at->diffForHumans() }}</p>
                    </div>
                    @unless ($c->is_staff)
                        <form method="post" action="{{ route('comments.report', $c) }}">
                            @csrf
                            <button type="submit" class="min-h-9 rounded-lg px-2 text-xs text-muted hover:text-accent-600" aria-label="Report this comment">Report</button>
                        </form>
                    @endunless
                </div>
                <p class="mt-3 whitespace-pre-line break-words">{{ $c->body }}</p>

                @if ($isStaff)
                    <div data-staff-actions class="mt-3 flex flex-wrap items-center gap-2">
                        <button type="button" @click="reply = ! reply" class="{{ $ghost }}">Reply</button>
                        <form method="post" action="{{ route('comments.pin', $c) }}">@csrf<button type="submit" class="{{ $ghost }}">{{ $c->pinned_at ? 'Unpin' : 'Pin to top' }}</button></form>
                    </div>
                    <form x-show="reply" style="display: none;" method="post" action="{{ route('comments.reply', $c) }}" class="mt-3 space-y-2">
                        @csrf
                        <label for="reply-{{ $c->id }}" class="sr-only">Your reply</label>
                        <textarea id="reply-{{ $c->id }}" name="body" rows="2" maxlength="1000" required placeholder="Write a reply as {{ auth()->user()->name }}" class="{{ $field }}"></textarea>
                        <button type="submit" class="inline-flex min-h-10 items-center rounded-xl bg-accent-600 px-5 text-sm font-semibold text-on-accent hover:bg-accent-700">Post reply</button>
                    </form>
                @endif

                @foreach ($replies[$c->id] ?? [] as $r)
                    <div class="mt-4 border-l-2 border-accent-600/40 pl-4">
                        <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-medium"><span>{{ $r->name }}</span>@if ($r->is_staff){!! $verified !!}@endif <span class="text-xs font-normal text-muted">{{ $r->created_at->diffForHumans() }}</span></p>
                        <p class="mt-1 whitespace-pre-line break-words">{{ $r->body }}</p>
                    </div>
                @endforeach
            </li>
        @empty
            <li class="rounded-2xl border border-dashed border-line p-6 text-center text-sm text-muted">No comments yet. Be the first to share what this song means to you.</li>
        @endforelse
    </ul>
</section>
