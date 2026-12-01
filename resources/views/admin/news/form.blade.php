@php
    $f = 'mt-1 w-full rounded-lg border border-line bg-page px-3 py-2 focus:border-accent-600 focus:outline-none focus:ring-2 focus:ring-accent-600/30';
    $editing = $article->exists;
    $publishedValue = old('published_at', $article->published_at?->copy()->setTimezone('Africa/Kigali')->format('Y-m-d\TH:i'));
@endphp
<x-admin-layout :title="$editing ? 'Edit article' : 'New article'">
    <form method="post" enctype="multipart/form-data" action="{{ $editing ? route('admin.news.update', $article) : route('admin.news.store') }}" class="max-w-3xl space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h1 class="text-2xl font-bold">{{ $editing ? 'Edit article' : 'New article' }}</h1>
        @if (session('status'))<div class="rounded-lg border border-line bg-accent-50 p-4 text-sm">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="rounded-lg border border-red-500/50 p-4 text-sm"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

        <label class="block"><span class="font-medium">Title</span>
            <input name="title" value="{{ old('title', $article->title) }}" required maxlength="200" class="{{ $f }}"></label>

        @unless ($editing)
            <label class="block"><span class="font-medium">Web address (optional)</span>
                <input name="slug" value="{{ old('slug') }}" placeholder="auto-made from the title" class="{{ $f }}">
                <span class="text-sm text-muted">Lowercase letters, numbers and hyphens. It cannot be changed later.</span></label>
        @endunless

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block"><span class="font-medium">Category</span>
                <select name="category" class="{{ $f }}">@foreach (\App\Models\NewsArticle::CATEGORIES as $c)<option @selected(old('category', $article->category) === $c)>{{ $c }}</option>@endforeach</select></label>
            <label class="block"><span class="font-medium">Author name</span>
                <input name="author_name" value="{{ old('author_name', $article->author_name) }}" placeholder="Defaults to your name" class="{{ $f }}"></label>
        </div>

        <label class="block"><span class="font-medium">Summary (shown in lists and search results)</span>
            <textarea name="excerpt" rows="2" maxlength="320" class="{{ $f }}">{{ old('excerpt', $article->excerpt) }}</textarea></label>

        <label class="block"><span class="font-medium">Article (Markdown)</span>
            <textarea name="body" rows="18" required class="{{ $f }} font-mono text-sm">{{ old('body', $article->body) }}</textarea>
            <span class="text-sm text-muted">Use <code>## Heading</code>, <code>**bold**</code>, <code>- list</code>. Link songs and artists inside the text, for example <code>[Njozi](/songs/njozi)</code> or <code>[Artist](/artists/artist-slug)</code>. These internal links help readers and search engines.</span></label>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block"><span class="font-medium">Cover image</span>
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="{{ $f }}">
                <span class="text-sm text-muted">JPG, PNG or WebP, up to 3 MB. A wide image (16:9) works best.</span>
                @if ($article->coverUrl())<img src="{{ $article->coverUrl() }}" alt="" class="mt-2 h-24 rounded-lg">@endif</label>
            <label class="block"><span class="font-medium">Cover image description</span>
                <input name="cover_alt" value="{{ old('cover_alt', $article->cover_alt) }}" maxlength="200" class="{{ $f }}"></label>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block"><span class="font-medium">Artists in this article</span>
                <input name="artist_names" value="{{ old('artist_names', $artistNames) }}" placeholder="Names or slugs, separated by commas" class="{{ $f }}"></label>
            <label class="block"><span class="font-medium">Songs in this article</span>
                <input name="song_names" value="{{ old('song_names', $songNames) }}" placeholder="Titles or slugs, separated by commas" class="{{ $f }}"></label>
        </div>

        <fieldset class="space-y-3 rounded-xl border border-line p-4">
            <legend class="px-1 font-medium">Search appearance</legend>
            <label class="block"><span class="text-sm">Title for Google (optional)</span><input name="seo_title" value="{{ old('seo_title', $article->seo_title) }}" maxlength="200" class="{{ $f }}"></label>
            <label class="block"><span class="text-sm">Description for Google (optional)</span><textarea name="seo_description" rows="2" maxlength="320" class="{{ $f }}">{{ old('seo_description', $article->seo_description) }}</textarea></label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="noindex" value="1" @checked(old('noindex', $article->noindex)) class="size-4"> Keep this article out of Google</label>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block"><span class="font-medium">Status</span>
                <select name="status" class="{{ $f }}"><option value="draft" @selected(old('status', $article->status) === 'draft')>Draft (not public)</option><option value="published" @selected(old('status', $article->status) === 'published')>Published</option></select></label>
            <label class="block"><span class="font-medium">Publish date and time</span>
                <input type="datetime-local" name="published_at" value="{{ $publishedValue }}" class="{{ $f }}">
                <span class="text-sm text-muted">Rwanda time (CAT). Leave empty to publish now. A future time schedules it.</span></label>
        </div>

        <div class="flex gap-3">
            <button class="min-h-11 rounded-lg bg-accent-600 px-6 font-semibold text-on-accent hover:bg-accent-700">Save</button>
            <a href="{{ route('admin.news.index') }}" class="inline-flex min-h-11 items-center px-4 text-muted hover:text-ink">Back to list</a>
        </div>
    </form>
</x-admin-layout>
