@php($owner = auth()->check() && \App\Models\Artist::where('claimed_by', auth()->id())->exists())
<x-layouts.app title="Vocal Vibes Nation Pro: free profiles for artists" description="Claim your artist profile on Vocal Vibes Nation Pro. Free for Rwandan and East African artists: a page you control, correct lyrics, and every song found on Google.">
    <section class="hero-lines rounded-3xl border border-line bg-surface px-6 py-12 text-ink sm:px-12 sm:py-16">
        <p class="text-sm font-semibold text-accent-600">Vocal Vibes Nation Pro</p>
        <h1 class="mt-3 max-w-2xl text-4xl font-bold leading-tight sm:text-5xl">Your music. Your page. Your lyrics.</h1>
        <p class="mt-5 max-w-xl text-lg text-muted">Free for Rwandan and East African artists. Claim your profile, keep your lyrics correct, and get found by the people searching for your songs.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            @auth
                @if ($owner)
                    <a href="{{ route('pro.dashboard') }}" class="inline-flex min-h-12 items-center rounded-full bg-accent-600 px-6 font-semibold text-on-accent hover:bg-accent-700">Open your dashboard</a>
                @else
                    <a href="{{ route('pro.claim') }}" class="inline-flex min-h-12 items-center rounded-full bg-accent-600 px-6 font-semibold text-on-accent hover:bg-accent-700">Claim your profile</a>
                @endif
            @else
                <a href="{{ route('register') }}" class="inline-flex min-h-12 items-center rounded-full bg-accent-600 px-6 font-semibold text-on-accent hover:bg-accent-700">Create a free account</a>
                <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center rounded-full border border-line px-6 font-semibold hover:bg-page">Log in to claim</a>
            @endauth
        </div>
    </section>

    <section class="mt-12" aria-labelledby="get-heading">
        <h2 id="get-heading" class="text-2xl font-bold">What artists get</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['Your profile, in your hands', 'Claim your page and prove it is you. Your name, bio and songs stay under your control.', true],
                ['Found on Google', 'Every artist and song page is listed for search, so fans find your lyrics the moment they look.', true],
                ['Correct your own lyrics', 'Send the right words and our editors publish them with your name as the source.', true],
                ['Upload your songs', 'Add new songs and lyrics to your profile yourself.', false],
                ['See who is listening', 'Views for each of your songs, so you know what fans care about.', false],
                ['Verified badge', 'A mark on your page so fans know it is the real you.', false],
            ] as [$title, $text, $live])
                <div class="rounded-xl border border-line bg-surface p-5">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="text-lg font-semibold">{{ $title }}</h3>
                        @unless ($live)<span class="shrink-0 rounded-full bg-sun px-2.5 py-0.5 text-xs font-medium text-on-sun">Coming soon</span>@endunless
                    </div>
                    <p class="mt-2 text-sm text-muted">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mt-12" aria-labelledby="how-heading">
        <h2 id="how-heading" class="text-2xl font-bold">How it works</h2>
        <ol class="mt-5 grid gap-4 sm:grid-cols-3">
            @foreach ([
                ['Create a free account', 'It takes a minute. No payment, now or later for the features above.'],
                ['Send your claim', 'Tell us who you are and share a link from your official YouTube, Instagram or Facebook.'],
                ['We check and approve', 'An editor reviews your proof. Once approved, the profile is yours.'],
            ] as $i => [$title, $text])
                <li class="rounded-2xl border border-line bg-surface p-5">
                    <span class="flex size-9 items-center justify-center rounded-full bg-accent-600 font-bold text-on-accent">{{ $i + 1 }}</span>
                    <h3 class="mt-3 text-lg font-semibold">{{ $title }}</h3>
                    <p class="mt-1 text-sm text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="mt-12 max-w-3xl" aria-labelledby="faq-heading">
        <h2 id="faq-heading" class="text-2xl font-bold">Questions</h2>
        <div class="mt-4 divide-y divide-line rounded-2xl border border-line bg-surface">
            @foreach ([
                ['Is it really free?', 'Yes. Claiming and managing your profile costs nothing.'],
                ['How do you check it is me?', 'We look at the link you send. It should come from your official channel, so we can see it belongs to you. We may write back for more proof.'],
                ['Can a manager or label claim for an artist?', 'Yes. Choose "Manager" or "Label" in the form and tell us who you represent.'],
                ['What if someone already claimed my name?', 'Send your claim anyway, or contact us on the corrections page, and an editor will look into it.'],
                ['Can I ask for a song to be removed?', 'Yes. Use the takedown page and we act quickly.'],
            ] as [$q, $a])
                <details class="group p-4">
                    <summary class="cursor-pointer font-medium">{{ $q }}</summary>
                    <p class="mt-2 text-sm text-muted">{{ $a }}</p>
                </details>
            @endforeach
        </div>
        <p class="mt-3 text-sm"><a href="{{ route('legal.takedown') }}" class="text-accent-600 hover:underline">Takedown requests</a></p>
    </section>

    <section class="mt-12 rounded-2xl border border-line bg-surface p-8 text-center">
        <h2 class="text-2xl font-bold">Ready to claim your page?</h2>
        <p class="mx-auto mt-2 max-w-md text-muted">Join the artists who keep their lyrics right and their fans close.</p>
        <a href="{{ auth()->check() ? route('pro.claim') : route('register') }}" class="mt-5 inline-flex min-h-12 items-center rounded-full bg-accent-600 px-6 font-semibold text-on-accent hover:bg-accent-700">{{ auth()->check() ? 'Claim your profile' : 'Create a free account' }}</a>
    </section>
</x-layouts.app>
