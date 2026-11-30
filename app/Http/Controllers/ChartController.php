<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Top 20 songs by real recorded views. Nothing is invented or padded. */
class ChartController extends Controller
{
    private const PERIODS = ['week' => 7, 'month' => 30, 'all' => null];

    public function index(Request $request): View
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : 'week';
        $rows = Cache::remember("chart.v1.$period", 600, fn () => $this->compute(self::PERIODS[$period]));

        $songs = Song::publiclyVisible()->with(['artists.image', 'cover', 'album.cover'])
            ->whereIn('songs.id', array_column($rows, 'id'))->get()->keyBy('id');

        $entries = collect($rows)->map(fn ($r) => $r + ['song' => $songs[$r['id']] ?? null])
            ->filter(fn ($r) => $r['song'])->values();

        return view('charts.index', compact('entries', 'period'));
    }

    private function compute(?int $days): array
    {
        $current = $this->ranked($days ? now()->subDays($days - 1)->toDateString() : null, null, 20);

        $previous = [];
        if ($days) {
            $ranked = $this->ranked(now()->subDays(2 * $days - 1)->toDateString(), now()->subDays($days)->toDateString(), 100);
            foreach ($ranked as $r) {
                $previous[$r['id']] = $r['rank'];
            }
        }

        return array_map(function ($r) use ($days, $previous) {
            $move = null; $delta = 0;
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

    /** @return list<array{id:int, views:int, rank:int}> only publicly visible songs, best first */
    private function ranked(?string $from, ?string $to, int $limit): array
    {
        $q = DB::table('daily_views')->where('type', 'song');
        if ($from) { $q->where('viewed_on', '>=', $from); }
        if ($to) { $q->where('viewed_on', '<=', $to); }
        $rows = $q->selectRaw('item_id, sum(views) as views')->groupBy('item_id')
            ->orderByDesc('views')->limit($limit * 3)->get();

        $visible = Song::publiclyVisible()->whereIn('songs.id', $rows->pluck('item_id'))->pluck('songs.id')->flip();

        $out = []; $rank = 0;
        foreach ($rows as $row) {
            if (! isset($visible[$row->item_id]) || (int) $row->views < 1) { continue; }
            $out[] = ['id' => (int) $row->item_id, 'views' => (int) $row->views, 'rank' => ++$rank];
            if ($rank >= $limit) { break; }
        }

        return $out;
    }
}
