<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Song;
use App\Support\KaraokeLines;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SongSyncController extends Controller
{
    public function edit(int $id): View
    {
        $song = Song::with('currentLyric')->findOrFail($id);
        $body = (string) ($song->currentLyric?->body ?? '');
        $lines = KaraokeLines::fromBody($body);
        $saved = KaraokeLines::decode($song->lyrics_sync);

        $times = [];
        foreach ($lines as $i => $text) {
            $times[] = (isset($saved[$i]) && $saved[$i]['x'] === $text) ? $saved[$i]['t'] : null;
        }

        return view('admin.songs.sync', compact('song', 'lines', 'times'));
    }

    public function bySlug(string $slug): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('admin.songs.sync', Song::where('slug', $slug)->firstOrFail()->id);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $song = Song::with('currentLyric')->findOrFail($id);
        $data = $request->validate([
            'lines' => 'present|array|max:400',
            'lines.*.t' => 'required|numeric|min:0|max:36000',
            'lines.*.x' => 'required|string|max:300',
        ]);

        $lines = [];
        $prev = 0.0;
        foreach ($data['lines'] as $l) {
            $t = round((float) $l['t'], 2);
            if ($t < $prev) {
                return response()->json(['message' => 'Times must go up from the first line to the last.'], 422);
            }
            $prev = $t;
            $lines[] = ['t' => $t, 'x' => trim(strip_tags($l['x']))];
        }
        if ($lines && count($lines) < 3) {
            return response()->json(['message' => 'Mark at least 3 lines.'], 422);
        }

        $payload = $lines ? json_encode(['v' => 1, 'h' => md5((string) ($song->currentLyric?->body ?? '')), 'lines' => $lines], JSON_UNESCAPED_UNICODE) : null;
        DB::table('songs')->where('id', $song->id)->update(['lyrics_sync' => $payload]);

        return response()->json(['ok' => true, 'count' => count($lines)]);
    }
}
