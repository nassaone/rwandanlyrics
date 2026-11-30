<x-layouts.app title="Claim your artist profile" description="Send a claim for your artist profile on Vocal Vibes Nation Pro." robots="noindex,follow">
    <div class="max-w-2xl">
        <h1 class="text-3xl font-bold">Claim your artist profile</h1>
        <p class="mt-2 text-muted">Tell us who you are. An editor checks the proof link, then the profile becomes yours.</p>

        @if (session('status'))
            <div class="mt-5 rounded-lg border border-line bg-accent-50 p-4 text-sm" role="status">{{ session('status') }}</div>
        @endif

        <form method="post" action="{{ route('pro.claim.store') }}" class="mt-6 space-y-5 rounded-xl border border-line bg-surface p-5">
            @csrf
            <div>
                <label for="artist_name" class="block font-medium">Artist name</label>
                <input id="artist_name" name="artist_name" value="{{ old('artist_name') }}" required maxlength="120" class="mt-1 block min-h-11 w-full rounded-lg border border-line bg-page px-3 py-2">
                <p class="mt-1 text-sm text-muted">Type it as it appears on the site. If we do not have you yet, we will create your page.</p>
                @error('artist_name')<p class="mt-1 text-sm font-medium" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="role" class="block font-medium">I am the</label>
                <select id="role" name="role" class="mt-1 block min-h-11 w-full rounded-lg border border-line bg-page px-3 py-2">
                    @foreach (['artist' => 'Artist', 'manager' => 'Manager', 'label' => 'Label'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', 'artist') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="proof_url" class="block font-medium">Proof link</label>
                <input id="proof_url" name="proof_url" type="url" value="{{ old('proof_url') }}" required placeholder="https://www.youtube.com/@yourchannel" class="mt-1 block min-h-11 w-full rounded-lg border border-line bg-page px-3 py-2">
                <p class="mt-1 text-sm text-muted">A link from your official YouTube, Instagram or Facebook that shows it is you.</p>
                @error('proof_url')<p class="mt-1 text-sm font-medium" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone" class="block font-medium">Phone or WhatsApp <span class="font-normal text-muted">(optional)</span></label>
                <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" class="mt-1 block min-h-11 w-full rounded-lg border border-line bg-page px-3 py-2">
            </div>
            <div>
                <label for="message" class="block font-medium">Anything else we should know <span class="font-normal text-muted">(optional)</span></label>
                <textarea id="message" name="message" rows="4" maxlength="1000" class="mt-1 block w-full rounded-lg border border-line bg-page px-3 py-2">{{ old('message') }}</textarea>
            </div>
            <div>
                <label class="flex items-start gap-3"><input type="checkbox" name="authority" value="1" class="mt-1 size-5" @checked(old('authority'))><span>I am this artist, or I am allowed to represent them.</span></label>
                @error('authority')<p class="mt-1 text-sm font-medium" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-accent-600 px-6 font-medium text-on-accent hover:bg-accent-700">Send claim</button>
        </form>

        @if ($claims->isNotEmpty())
            <h2 class="mt-10 text-xl font-bold">Your claims</h2>
            <ul class="mt-3 divide-y divide-line rounded-2xl border border-line bg-surface">
                @foreach ($claims as $claim)
                    <li class="flex flex-wrap items-center justify-between gap-2 p-4">
                        <div>
                            <p class="font-medium">{{ $claim->artist?->name ?? $claim->artist_name }}</p>
                            @if ($claim->review_note)<p class="text-sm text-muted">{{ $claim->review_note }}</p>@endif
                            @if ($claim->status === 'approved')<a href="{{ route('pro.dashboard') }}" class="text-sm text-accent-600 hover:underline">Open your dashboard</a>@endif
                        </div>
                        <span class="rounded-full border border-line px-3 py-0.5 text-sm">{{ ucfirst($claim->status) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
