<?php

namespace App\Support;

/** Helpers for karaoke timing: which lyric lines get a time, and how saved timing is read back. */
class KaraokeLines
{
    /** Singable lines only: no blank lines and no [Verse 1] style labels. */
    public static function fromBody(?string $body): array
    {
        $out = [];
        foreach (preg_split('/\R/u', (string) $body) as $line) {
            $line = trim($line);
            if ($line === '' || preg_match('/^\[.+\]$/u', $line)) {
                continue;
            }
            $out[] = $line;
        }

        return array_slice($out, 0, 400);
    }

    /** @return array<int, array{t: float, x: string}> */
    public static function decode(?string $json): array
    {
        if (! $json) {
            return [];
        }
        $data = json_decode($json, true);
        $lines = is_array($data['lines'] ?? null) ? $data['lines'] : [];
        $out = [];
        foreach ($lines as $l) {
            if (is_array($l) && isset($l['t'], $l['x']) && is_numeric($l['t'])) {
                $out[] = ['t' => (float) $l['t'], 'x' => (string) $l['x']];
            }
        }

        return $out;
    }
}
