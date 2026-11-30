<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Top songs by real recorded views. Nothing is invented or padded. */
class ChartController extends Controller
{
    private const PERIODS = ['week' => 7, 'month' => 30, 'all' => null];

    public function index(Request $request): View
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : 'week';
        $entries = $this->entries($period, 20);

        return view('charts.index', compact('entries', 'period'));
    }

    /** Chart rows with their Song models, best first. Cached for 10 minutes. */
    public function entries(string $period = 'week', int $limit = 20): Collection
    {
        $period = array_key_exists($period, self::PERIODS) ? $period : 'week';
        $rows = Cache::remember("chart.v2.$period", 600, fn () => $this->compute(self::PERIODS[$period]));
        $rows = array_slice($rows, 0, $limit);

        $songs = Song::publiclyVisible()->with(['artists.image', 'cover', 'album.cover'])
            ->whereIn('songs.id', array_column($rows, 'id'))->get()->keyBy('id');

        return collect($rows)->map(fn ($r) => $r + ['song' => $songs[$r['id']] ?? null])
            ->filter(fn ($r) => $r['song'])->values();
    }

    private function compute(?int $days): array
    {
        $current = $this->ranked($days ? now()->subDays($days - 1)->toDateString() : null, null, 20);

        $previous = [];
        if ($days) {
            foreach ($this->ranked(now()->subDays(2 * $days - 1)->toDateString(), now()->subDays($days)->toDateString(), 100) as $r) {
                $previous[$r['id']] = $r['rank'];
            }
        }

        return array_map(function ($r) use ($days, $previous) {
            $move = null;
            $delta = 0;
            if ($days) {
                if (! isset($previous[$r['id']])) {
                    $move = 'new';
                } else {
                    $delta = $previous[$r['id']] - $r['rank'];
                    $move = $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'same');
                }
            }

            return $r + ['move' => $move, 'delta' => abs($delta)];
        }, $current);
    }

    /** One query: only publicly visible songs, ranked by summed views. @return list<array{id:int, views:int, rank:int}> */
    private function ranked(?string $from, ?string $to, int $limit): array
    {
        $sub = DB::table('daily_views')->where('type', 'song');
        if ($from) { $sub->where('viewed_on', '>=', $from); }
        if ($to) { $sub->where('viewed_on', '<=', $to); }
        $sub->selectRaw('item_id, sum(views) as views')->groupBy('item_id');

        $rows = Song::publiclyVisible()->joinSub($sub, 'v', 'v.item_id', '=', 'songs.id')
            ->where('v.views', '>=', 1)->orderByDesc('v.views')->orderBy('songs.id')
            ->limit($limit)->get(['songs.id', 'v.views']);

        $out = [];
        foreach ($rows as $i => $row) {
            $out[] = ['id' => (int) $row->id, 'views' => (int) $row->views, 'rank' => $i + 1];
        }

        return $out;
    }
}
