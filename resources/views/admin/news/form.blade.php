@php
    $f = 'mt-1 w-full rounded-lg border border-line bg-page px-3 py-2 focus:border-accent-600 focus:outline-none focus:ring-2 focus:ring-accent-600/30';
    $editing = $article->exists;
    $publishedValue = old('published_at', $article->published_at?->copy()->setTimezone('Africa/Kigali')->format('Y-m-d\TH:i'));
    $format = old('format', $editing ? ($article->format ?: 'markdown') : 'html');
@endphp
<x-admin-layout :title="$editing ? 'Edit article' : 'New article'">
    <style>
        .jodit-container:not(.jodit_inline) { border: 1px solid var(--color-line) !important; border-radius: .75rem; overflow: hidden; background: var(--color-surface) !important; }
        .jodit-container .jodit-toolbar__box:not(:empty) { background: var(--color-surface) !important; border-bottom: 1px solid var(--color-line) !important; }
        .jodit-container .jodit-workplace { background: var(--color-page) !important; }
        .jodit-container .jodit-wysiwyg { background: var(--color-page) !important; color: var(--color-ink) !important; font-size: 1.05rem; line-height: 1.7; padding: 1rem 1.25rem !important; }
        .jodit-container .jodit-wysiwyg h2, .jodit-container .jodit-wysiwyg h3, .jodit-container .jodit-wysiwyg h4 { font-family: var(--font-display); }
        .jodit-container .jodit-wysiwyg a { color: var(--color-accent-600); }
        .jodit-container .jodit-wysiwyg blockquote { border-left: 3px solid var(--color-accent-600); margin-left: 0; padding-left: 1rem; color: var(--color-ink); }
        .jodit-container .jodit-wysiwyg table, .jodit-container .jodit-wysiwyg td, .jodit-container .jodit-wysiwyg th { border-color: var(--color-line) !important; }
        .jodit-container .jodit-placeholder { color: var(--color-muted) !important; }
        .jodit-container .jodit-toolbar-button__button, .jodit-container .jodit-toolbar-button__text, .jodit-container .jodit-toolbar-button__trigger { color: var(--color-ink) !important; }
        .jodit-container .jodit-icon { fill: var(--color-ink) !important; stroke: var(--color-ink) !important; }
        .jodit-container .jodit-toolbar-button_disabled .jodit-icon, .jodit-container .jodit-toolbar-button[disabled] .jodit-icon { opacity: .35; }
        .jodit-container .jodit-toolbar-button:hover:not([disabled]) .jodit-toolbar-button__button { background: color-mix(in srgb, var(--color-accent-600) 22%, transparent) !important; }
        .jodit-container .jodit-toolbar-button_active .jodit-toolbar-button__button { background: color-mix(in srgb, var(--color-accent-600) 35%, transparent) !important; }
        .jodit-container .jodit-toolbar__box .jodit-ui-separator { border-color: var(--color-line) !important; }
        .jodit-container .jodit-status-bar { background: var(--color-surface) !important; color: var(--color-muted) !important; border-top: 1px solid var(--color-line) !important; }
        .jodit-container .jodit-status-bar .jodit-status-bar__item, .jodit-container .jodit-status-bar .jodit-status-bar__item span { color: var(--color-muted) !important; }
        .jodit-popup__content, .jodit-dialog__panel, .jodit-ui-group, .jodit-ui-block { background: var(--color-surface) !important; color: var(--color-ink) !important; }
        .jodit-popup__content .jodit-toolbar-button__text, .jodit-dialog__header-title, .jodit-ui-input__label, .jodit-ui-checkbox__label { color: var(--color-ink) !important; }
        .jodit-ui-input__input, .jodit-ui-input__wrapper input, .jodit-ui-block input, .jodit-ui-block textarea { background: var(--color-page) !important; color: var(--color-ink) !important; border-color: var(--color-line) !important; }
        .jodit-ui-button_variant_primary, .jodit-ui-button_status_primary { background: var(--color-accent-600) !important; color: var(--color-on-accent) !important; }
        .jodit-tabs__buttons .jodit-ui-button { color: var(--color-ink) !important; }
    </style>
    <form id="news-form" method="post" enctype="multipart/form-data" action="{{ $editing ? route('admin.news.update', $article) : route('admin.news.store') }}" class="max-w-4xl space-y-5">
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

        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-medium">Article</span>
                <label class="flex items-center gap-2 text-sm">Format
                    <select name="format" id="format" class="rounded-lg border border-line bg-page px-2 py-1">
                        <option value="html" @selected($format === 'html')>HTML (visual editor)</option>
                        <option value="markdown" @selected($format === 'markdown')>Markdown</option>
                    </select></label>
            </div>
            <textarea name="body" id="body" rows="18" class="{{ $f }} font-mono text-sm">{{ old('body', $article->body) }}</textarea>
            <p id="help-markdown" class="mt-1 hidden text-sm text-muted">Use <code>## Heading</code>, <code>**bold**</code>, <code>- list</code>. Link songs and artists inside the text, for example <code>[Njozi](/songs/njozi)</code>.</p>
            <p id="help-html" class="mt-1 hidden text-sm text-muted">Use the toolbar for headings, lists, links, images, tables and YouTube videos. Press <strong>&lt;/&gt;</strong> to see or edit the HTML. Link songs and artists with addresses like <code>/songs/njozi</code>. Scripts, colours, inline styles and other embeds are removed automatically. Changing the format does not convert text you already wrote.</p>
        </div>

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

    <script>
    (function () {
        var form = document.getElementById('news-form');
        var format = document.getElementById('format');
        var body = document.getElementById('body');
        var helpMd = document.getElementById('help-markdown');
        var helpHtml = document.getElementById('help-html');
        var editor = null;
        var BASE = 'https://cdnjs.cloudflare.com/ajax/libs/jodit/4.7.6/es2021/jodit.min';
        var token = document.querySelector('#news-form input[name=_token]').value;

        function load(done) {
            if (window.Jodit) return done();
            var css = document.createElement('link');
            css.rel = 'stylesheet'; css.href = BASE + '.css';
            document.head.appendChild(css);
            var js = document.createElement('script');
            js.src = BASE + '.js'; js.onload = done;
            js.onerror = function () { alert('The visual editor could not load. You can still write HTML in the plain box, or switch to Markdown.'); };
            document.head.appendChild(js);
        }

        function start() {
            load(function () {
                if (editor || format.value !== 'html') return;
                var dark = document.documentElement.getAttribute('data-theme') !== 'light';
                editor = Jodit.make(body, {
                    theme: 'default',
                    height: 560, minHeight: 360,
                    toolbarAdaptive: true, toolbarSticky: false,
                    showXPathInStatusbar: false, showCharsCounter: true, showWordsCounter: true,
                    askBeforePasteHTML: false, askBeforePasteFromWord: false,
                    defaultActionOnPaste: 'insert_clear_html', defaultActionOnPasteFromWord: 'insert_clear_html',
                    removeButtons: ['font', 'fontsize', 'brush', 'align', 'left', 'center', 'right', 'justify', 'indent', 'outdent', 'copyformat', 'symbols', 'print', 'preview', 'file', 'classSpan', 'spellcheck', 'ai-commands', 'ai-assistant', 'speechRecognize', 'lineHeight', 'cut', 'copy', 'paste', 'selectall', 'superscript', 'subscript', 'find', 'about'],
                    buttons: ['paragraph', 'bold', 'italic', 'underline', 'strikethrough', '|', 'ul', 'ol', '|', 'link', 'image', 'video', 'table', 'hr', '|', 'undo', 'redo', 'eraser', '|', 'fullsize', 'source'],
                    link: { openInNewTabCheckbox: true, noFollowCheckbox: false },
                    uploader: {
                        url: @json(route('admin.news.upload-image')),
                        format: 'json',
                        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                        isSuccess: function (resp) { return !!resp.success; },
                        getMessage: function (resp) { return resp.message || ''; },
                        process: function (resp) { return { files: resp.files || [], path: '', baseurl: resp.baseurl || '', error: resp.error ? 1 : 0, msg: resp.message || '' }; },
                        defaultHandlerSuccess: function (data) {
                            var j = this.j || this, sel = j.s || j.selection;
                            (data.files || []).forEach(function (url) { sel.insertImage(url, null, 'auto'); });
                        },
                        error: function (e) { alert(e && e.message ? e.message : 'The image could not be uploaded (JPG, PNG or WebP, up to 3 MB).'); }
                    }
                });
            });
        }

        function stop() {
            if (editor) { body.value = editor.value; editor.destruct(); editor = null; }
        }

        function apply() {
            var isHtml = format.value === 'html';
            helpHtml.classList.toggle('hidden', !isHtml);
            helpMd.classList.toggle('hidden', isHtml);
            isHtml ? start() : stop();
        }

        format.addEventListener('change', apply);
        form.addEventListener('submit', function () { if (editor) body.value = editor.value; });
        apply();
    })();
    </script>
</x-admin-layout>
