<x-admin-layout title="Artist claims">
    <div class="space-y-5">
        <h1 class="text-2xl font-bold">Artist claims</h1>

        @if (session('status'))
            <div class="rounded-lg border border-line bg-accent-50 p-4 text-sm">{{ session('status') }}</div>
        @endif
        @error('claim')<div class="rounded-lg border border-line p-4 text-sm font-medium" role="alert">{{ $message }}</div>@enderror

        @forelse ($claims as $claim)
            <article class="rounded-xl border border-line bg-surface p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold">{{ $claim->artist?->name ?? $claim->artist_name }}
                            @unless ($claim->artist)<span class="text-sm font-normal text-muted">(new artist)</span>@endunless
                        </h2>
                        <p class="text-sm text-muted">{{ ucfirst($claim->role) }} · {{ $claim->user?->name }} ({{ $claim->user?->email }}) · {{ $claim->created_at->diffForHumans() }}</p>
                    </div>
                    <span class="rounded-full border border-line px-3 py-0.5 text-sm">{{ ucfirst($claim->status) }}</span>
                </div>
                <p class="mt-3 text-sm break-all">Proof: <a href="{{ $claim->proof_url }}" target="_blank" rel="noopener nofollow" class="text-accent-600 hover:underline">{{ $claim->proof_url }}</a></p>
                @if ($claim->phone)<p class="text-sm">Phone: {{ $claim->phone }}</p>@endif
                @if ($claim->message)<p class="mt-2 whitespace-pre-line text-sm">{{ $claim->message }}</p>@endif
                @if ($claim->review_note)<p class="mt-2 text-sm text-muted">Note: {{ $claim->review_note }}</p>@endif

                @if ($claim->isPending())
                    <div class="mt-4 flex flex-wrap items-end gap-3">
                        <form method="post" action="{{ route('admin.claims.approve', $claim) }}">
                            @csrf
                            <button type="submit" class="min-h-11 rounded-md bg-accent-600 px-4 py-2 text-sm font-medium text-on-accent hover:bg-accent-700">Approve and give ownership</button>
                        </form>
                        <form method="post" action="{{ route('admin.claims.reject', $claim) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <input name="review_note" maxlength="500" placeholder="Reason (shown to the artist)" class="min-h-11 rounded-md border border-line bg-page px-3 py-2 text-sm">
                            <button type="submit" class="min-h-11 rounded-md border border-line px-4 py-2 text-sm font-medium hover:bg-page">Reject</button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <p class="text-muted">No claims yet.</p>
        @endforelse

        {{ $claims->links() }}
    </div>
</x-admin-layout>
