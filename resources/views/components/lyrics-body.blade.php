@props(['text'])
@php
    // Turns "[Verse 1]" lines into section labels and blank lines into stanza breaks.
    $stanzas = [];
    $current = ['label' => null, 'lines' => []];
    $flush = function () use (&$stanzas, &$current) {
        if ($current['label'] !== null || $current['lines']) {
            $stanzas[] = $current;
        }
        $current = ['label' => null, 'lines' => []];
    };
    foreach (preg_split('/\R/u', trim((string) $text)) as $line) {
        $line = rtrim($line);
        if (trim($line) === '') {
            $flush();

            continue;
        }
        if (preg_match('/^\s*\[(.+?)\]\s*$/u', $line, $m)) {
            $flush();
            $current['label'] = trim($m[1]);

            continue;
        }
        $current['lines'][] = $line;
    }
    $flush();
    // Some imports put a blank line after every line. When almost every stanza is a single line,
    // treat the text as one flowing block instead of one gap per line.
    $single = count(array_filter($stanzas, fn ($s) => count($s['lines']) === 1 && $s['label'] === null));
    if (count($stanzas) > 6 && $single / count($stanzas) > 0.7) {
        $merged = [];
        foreach ($stanzas as $s) {
            if ($s['label'] === null && $merged && end($merged)['label'] === null) {
                $merged[array_key_last($merged)]['lines'] = array_merge(end($merged)['lines'], $s['lines']);
            } else {
                $merged[] = $s;
            }
        }
        $stanzas = $merged;
    }
@endphp
<div {{ $attributes->class('lyrics') }}>
    @foreach ($stanzas as $stanza)
        <div class="mt-6 first:mt-0">
            @if ($stanza['label'])
                <p class="mb-2 font-sans text-sm font-semibold text-accent-600">{{ $stanza['label'] }}</p>
            @endif
            @foreach ($stanza['lines'] as $line)
                <p>{{ $line }}</p>
            @endforeach
        </div>
    @endforeach
</div>
