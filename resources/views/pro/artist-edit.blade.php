@php($selected = array_map('intval', (array) old('genre_ids', $artist->genres->pluck('id')->all())))
<x-layouts.app title="Edit {{ $artist->name }}" robots="noindex,follow">
    <div class="max-w-2xl">
        <a href="{{ route('pro.dashboard') }}" class="text-sm text-accent-600 hover:underline">Back to dashboard</a>
        <h1 class="mt-2 text-3xl font-bold">Edit {{ $artist->name }}</h1>
        <p class="mt-1 text-sm text-muted">Your name, page address and publishing status are managed by our editors. Contact us if one of them needs to change.</p>

        <form method="POST" action="{{ route('pro.artist.update', $artist) }}" enctype="multipart/form-data" class="mt-6 space-y-8">
            @csrf
            @method('PUT')

            <section class="space-y-4" aria-labelledby="about">
                <h2 id="about" class="text-lg font-semibold">About you</h2>
                <x-textarea name="bio" label="Biography (write it in your own words)" rows="8" :value="$artist->bio" />
                <x-field name="country_code" label="Country code (for example RW)" :value="$artist->country_code" maxlength="2" />
                <x-field name="website" type="url" label="Official website" :value="$artist->website" />
            </section>

            <section class="space-y-4" aria-labelledby="social">
                <h2 id="social" class="text-lg font-semibold">Your links</h2>
                @foreach ($social as $key => $label)
                    <div>
                        <label for="social-{{ $key }}" class="block text-sm font-medium">{{ $label }}</label>
                        <input id="social-{{ $key }}" name="social[{{ $key }}]" type="url" value="{{ old('social.'.$key, $links[$key] ?? '') }}" placeholder="https://" class="mt-1 block min-h-11 w-full rounded-lg border border-line bg-page px-3 py-2">
                        @error('social.'.$key)<p class="mt-1 text-sm font-medium" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </section>

            <fieldset>
                <legend class="text-lg font-semibold">Genres</legend>
                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2">
                    @foreach ($genres as $genre)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="genre_ids[]" value="{{ $genre->id }}" class="size-4" @checked(in_array($genre->id, $selected, true))> {{ $genre->name }}</label>
                    @endforeach
                </div>
            </fieldset>

            <section class="space-y-6" aria-labelledby="images-heading">
                <h2 id="images-heading" class="text-lg font-semibold">Images</h2>
                <x-image-field name="image" label="Profile photo" :media="$artist->image" />
                <x-image-field name="banner" label="Banner" :media="$artist->banner" />
            </section>

            <x-button type="submit">Save profile</x-button>
        </form>
    </div>
</x-layouts.app>
