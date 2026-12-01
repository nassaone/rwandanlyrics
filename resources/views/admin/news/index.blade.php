<x-admin-layout title="News">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">News</h1>
            <div class="flex flex-wrap gap-2">
                <form method="post" action="{{ route('admin.news.chart-recap') }}">@csrf<button class="min-h-10 rounded-md border border-line px-4 text-sm hover:bg-page">Create weekly chart recap draft</button></form>
                <a href="{{ route('admin.news.create') }}" class="inline-flex min-h-10 items-center rounded-md bg-accent-600 px-4 text-sm font-medium text-on-accent hover:bg-accent-700">New article</a>
            </div>
        </div>
        @if (session('status'))<div class="rounded-lg border border-line bg-accent-50 p-4 text-sm">{{ session('status') }}</div>@endif

        <ul class="divide-y divide-line rounded-xl border border-line">
            @forelse ($articles as $a)
                <li class="flex flex-wrap items-center justify-between gap-3 p-3">
                    <div class="min-w-0">
                        <p class="font-medium">{{ $a->title }}</p>
                        <p class="text-sm text-muted">{{ $a->category }} · {{ $a->isLive() ? 'Published '.$a->published_at->diffForHumans() : ($a->status === 'published' ? 'Scheduled '.$a->published_at->copy()->setTimezone('Africa/Kigali')->format('j M Y H:i') : 'Draft') }}</p>
                    </div>
                    <div class="flex items-center gap-3 text-sm">
                        <a href="{{ route('news.show', $a->slug) }}" class="text-accent-600 hover:underline">{{ $a->isLive() ? 'View' : 'Preview' }}</a>
                        <a href="{{ route('admin.news.edit', $a) }}" class="text-accent-600 hover:underline">Edit</a>
                        <form method="post" action="{{ route('admin.news.destroy', $a) }}" onsubmit="return confirm('Delete this article?')">@csrf @method('DELETE')<button class="text-muted hover:text-ink">Delete</button></form>
                    </div>
                </li>
            @empty
                <li class="p-4 text-sm text-muted">No articles yet. Write the first one, or create the weekly chart recap draft.</li>
            @endforelse
        </ul>
        {{ $articles->links() }}
    </div>
</x-admin-layout>
