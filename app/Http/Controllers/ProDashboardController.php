<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Submission;
use App\Models\User;
use App\Support\AuditLogger;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProDashboardController extends Controller
{
    public const SOCIAL = ['instagram' => 'Instagram', 'youtube' => 'YouTube', 'facebook' => 'Facebook', 'x' => 'X (Twitter)', 'tiktok' => 'TikTok', 'audiomack' => 'Audiomack', 'spotify' => 'Spotify'];

    public function __construct(private MediaService $media) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $artists = Artist::where('claimed_by', $user->id)->with('image')->orderBy('name')->get();
        if ($artists->isEmpty()) {
            return redirect()->route('pro.claim');
        }
        $this->ensureContributor($user);

        $since = now()->subDays(30)->toDateString();
        $cards = $artists->map(function (Artist $artist) use ($since) {
            $songIds = $artist->songs()->pluck('songs.id')->all();
            $songViews = fn () => DB::table('daily_views')->where('type', 'song')->whereIn('item_id', $songIds);

            return [
                'artist' => $artist,
                'songs' => count($songIds),
                'song_views_30' => (int) $songViews()->where('viewed_on', '>=', $since)->sum('views'),
                'song_views_all' => (int) $songViews()->sum('views'),
                'page_views_30' => (int) DB::table('daily_views')->where('type', 'artist')->where('item_id', $artist->id)->where('viewed_on', '>=', $since)->sum('views'),
                'top' => DB::table('daily_views')->join('songs', 'songs.id', '=', 'daily_views.item_id')
                    ->where('daily_views.type', 'song')->whereIn('daily_views.item_id', $songIds)->where('daily_views.viewed_on', '>=', $since)
                    ->groupBy('songs.id', 'songs.title')->orderByRaw('sum(daily_views.views) desc')->limit(5)
                    ->get(['songs.title', DB::raw('sum(daily_views.views) as total')]),
            ];
        });

        $submissions = Submission::where('user_id', $user->id)->latest()->limit(8)->get();

        return view('pro.dashboard', compact('cards', 'submissions'));
    }

    public function edit(Request $request, Artist $artist): View
    {
        $this->owned($request, $artist);

        return view('pro.artist-edit', [
            'artist' => $artist->load(['image', 'banner', 'genres']),
            'genres' => Genre::orderBy('name')->get(),
            'social' => self::SOCIAL,
            'links' => (array) $artist->social_links,
        ]);
    }

    public function update(Request $request, Artist $artist): RedirectResponse
    {
        $this->owned($request, $artist);

        $image = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        $data = $request->validate([
            'bio' => ['nullable', 'string', 'max:5000'],
            'country_code' => ['nullable', 'alpha', 'size:2'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'social' => ['nullable', 'array'],
            'social.*' => ['nullable', 'url:http,https', 'max:255'],
            'genre_ids' => ['nullable', 'array'],
            'genre_ids.*' => ['integer', 'exists:genres,id'],
            'image' => $image, 'image_alt' => ['nullable', 'string', 'max:200'], 'remove_image' => ['nullable', 'boolean'],
            'banner' => $image, 'banner_alt' => ['nullable', 'string', 'max:200'], 'remove_banner' => ['nullable', 'boolean'],
        ]);

        $social = Arr::only(array_filter((array) ($data['social'] ?? [])), array_keys(self::SOCIAL));

        $this->media->apply($artist, 'image_id', $data['image'] ?? null, $data['image_alt'] ?? null, (bool) ($data['remove_image'] ?? false), $request->user());
        $this->media->apply($artist, 'banner_id', $data['banner'] ?? null, $data['banner_alt'] ?? null, (bool) ($data['remove_banner'] ?? false), $request->user());

        $artist->fill([
            'bio' => $data['bio'] ?? null,
            'country_code' => filled($data['country_code'] ?? null) ? strtoupper($data['country_code']) : null,
            'website' => $data['website'] ?? null,
            'social_links' => $social ?: null,
        ]);
        $dirty = array_keys($artist->getDirty());
        $artist->save();
        $artist->genres()->sync($data['genre_ids'] ?? []);

        AuditLogger::record('artist.updated', $artist, ['fields' => $dirty, 'by' => 'owner']);

        return redirect()->route('pro.dashboard')->with('status', 'Your profile was saved.');
    }

    private function owned(Request $request, Artist $artist): void
    {
        abort_unless((int) $artist->claimed_by === (int) $request->user()->id || $request->user()->atLeast(Role::Admin), 403);
    }

    private function ensureContributor(User $user): void
    {
        if (! $user->atLeast(Role::Contributor)) {
            $user->forceFill(['role' => Role::Contributor])->save();
        }
    }
}
