<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex,nofollow">
<title>Sync lyrics: {{ $song->title }}</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#0b0a08;color:#f5efe3;font-family:system-ui,-apple-system,'Segoe UI',sans-serif;line-height:1.4}
a{color:#e6b04a}
.bar{position:sticky;top:0;z-index:5;background:#14110c;border-bottom:1px solid #2b2418;padding:12px 16px}
.bar h1{margin:0 0 8px;font-size:1.05rem}
.row1{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-start}
.vid{width:min(100%,320px);aspect-ratio:16/9;background:#000;border-radius:10px;overflow:hidden}
.vid iframe,#player{width:100%;height:100%}
.ctl{flex:1;min-width:220px}
#mark{width:100%;min-height:64px;border:0;border-radius:14px;background:#e6b04a;color:#17120a;font-size:1.05rem;font-weight:700;padding:10px 14px;cursor:pointer}
#mark small{display:block;font-weight:500;opacity:.75;margin-top:2px}
.btns{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
.btns button,.btns select{min-height:40px;border-radius:10px;border:1px solid #3a3020;background:#1c1710;color:#f5efe3;padding:0 12px;font-size:.9rem}
#save{background:#2d5a36;border-color:#3c7a49}
#status{margin-top:6px;font-size:.85rem;color:#cfc6b4;min-height:1.2em}
.list{padding:10px 16px 80px;max-width:800px;margin:0 auto}
.r{display:flex;gap:10px;align-items:center;padding:8px 6px;border-bottom:1px solid #1f1a12;border-radius:8px}
.r.cur{background:#1d1709;outline:1px solid #e6b04a}
.r.live .tx{color:#e6b04a}
.tm{flex:none;width:64px;font-variant-numeric:tabular-nums;color:#9d927c;font-size:.85rem}
.r.done .tm{color:#7fd08e}
.tx{flex:1;cursor:pointer}
.nudge{flex:none;display:flex;gap:4px}
.nudge button{width:38px;height:32px;border-radius:8px;border:1px solid #3a3020;background:#1c1710;color:#f5efe3;font-size:.75rem}
.warn{margin:12px 16px;padding:10px 12px;border:1px solid #6b4a14;border-radius:10px;background:#241a08;color:#f3d9a0}
#pad{display:none}
@media (max-width:700px){
 #mark{display:none}
 .vid{width:46vw}
 #pad{display:block;position:fixed;left:0;right:0;bottom:0;z-index:8;min-height:104px;border:0;border-top:3px solid #17120a;background:#e6b04a;color:#17120a;font-size:1.1rem;font-weight:800;padding:12px 16px calc(12px + env(safe-area-inset-bottom));touch-action:manipulation;-webkit-tap-highlight-color:transparent}
 #pad small{display:block;font-weight:600;opacity:.75;margin-top:3px;font-size:.85rem}
 .list{padding-bottom:160px}
}
</style>
</head>
<body>
<div class="bar">
    <h1>Sync lyrics: {{ $song->title }} &middot; <a href="{{ url('/admin/songs/'.$song->id.'/edit') }}">back to song</a></h1>
@if (! $song->youtube_id || ! $lines)
    <p class="warn" style="margin:0">{{ ! $song->youtube_id ? 'This song needs a YouTube video first.' : 'This song has no published lyrics to sync yet.' }}</p>
@else
    <div class="row1">
        <div class="vid"><div id="player"></div></div>
        <div class="ctl">
            <button id="mark" type="button"><span id="next">Press play, then tap here as each line starts</span><small>or press the space bar</small></button>
            <div class="btns">
                <button id="undo" type="button">Undo last</button>
                <select id="rate" aria-label="Speed"><option value="1">Speed 1x</option><option value="0.75">Speed 0.75x</option><option value="0.5">Speed 0.5x</option></select>
                <button id="save" type="button">Save timing</button>
                <button id="clear" type="button">Remove karaoke</button>
            </div>
            <div id="status"></div>
        </div>
    </div>
@endif
</div>

@if ($song->youtube_id && $lines)
<button id="pad" type="button"><span id="padtxt">TAP</span><small>tap as soon as the line starts</small></button>
<p class="warn">Tap the gold button the moment each line starts being sung. A small delay is removed for you. Fix any time with the -/+ buttons, then press Save. Tap a line to jump to it.</p>
<div class="list" id="list"></div>

<script>
(function () {
    var LINES = {{ \Illuminate\Support\Js::from($lines) }};
    var TIMES = {{ \Illuminate\Support\Js::from($times) }};
    var VID = {{ \Illuminate\Support\Js::from($song->youtube_id) }};
    var SAVE = {{ \Illuminate\Support\Js::from(route('admin.songs.sync.save', $song->id)) }};
    var TOKEN = document.querySelector('meta[name=csrf-token]').content;
    var times = TIMES.slice(), cur = 0, player = null, ready = false, timer = null;
    var list = document.getElementById('list'), status = document.getElementById('status');

    for (var i = 0; i < times.length; i++) { if (times[i] === null) { cur = i; break; } cur = i + 1; }

    function fmt(t) {
        if (t === null) return '--:--.-';
        var m = Math.floor(t / 60), s = (t - m * 60).toFixed(1);
        return m + ':' + (s < 10 ? '0' : '') + s;
    }
    function build() {
        list.innerHTML = '';
        LINES.forEach(function (text, i) {
            var r = document.createElement('div');
            r.className = 'r'; r.id = 'r' + i;
            r.innerHTML = '<span class="tm"></span><span class="tx"></span><span class="nudge"><button type="button" data-i="' + i + '" data-d="-0.1">-.1</button><button type="button" data-i="' + i + '" data-d="0.1">+.1</button></span>';
            r.querySelector('.tx').textContent = text;
            r.querySelector('.tx').addEventListener('click', function () { select(i); });
            list.appendChild(r);
        });
        paint();
    }
    function paint() {
        LINES.forEach(function (text, i) {
            var r = document.getElementById('r' + i);
            r.className = 'r' + (times[i] !== null ? ' done' : '') + (i === cur ? ' cur' : '');
            r.querySelector('.tm').textContent = fmt(times[i]);
        });
        document.getElementById('next').textContent = cur < LINES.length ? 'Next: ' + LINES[cur] : 'All lines marked. Press Save timing.';
        document.getElementById('padtxt').textContent = cur < LINES.length ? 'TAP: ' + LINES[cur] : 'All lines marked. Press Save timing.';
        var el = document.getElementById('r' + Math.min(cur, LINES.length - 1));
        if (el) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
    function select(i) {
        cur = i;
        if (ready) {
            var t = times[i] !== null ? times[i] : (i > 0 && times[i - 1] !== null ? times[i - 1] : 0);
            player.seekTo(Math.max(0, t - 1.5), true);
            player.playVideo();
        }
        paint();
    }
    function mark() {
        if (!ready || cur >= LINES.length) return;
        var t = Math.max(0, player.getCurrentTime() - 0.2);
        if (cur > 0 && times[cur - 1] !== null && t < times[cur - 1]) t = times[cur - 1];
        times[cur] = Math.round(t * 100) / 100;
        try { if (navigator.vibrate) navigator.vibrate(12); } catch (e) {}
        cur++;
        paint();
    }
    function say(msg) { status.textContent = msg; }
    function send(lines, done) {
        fetch(SAVE, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN }, body: JSON.stringify({ lines: lines }) })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) { done(res.ok ? null : (res.j.message || 'Could not save.')); })
            .catch(function () { done('Could not save. Check your connection.'); });
    }

    list.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-d]'); if (!b) return;
        var i = +b.dataset.i; if (times[i] === null) return;
        times[i] = Math.max(0, Math.round((times[i] + parseFloat(b.dataset.d)) * 100) / 100);
        paint();
        if (ready) { player.seekTo(Math.max(0, times[i] - 0.3), true); player.playVideo(); }
    });
    document.getElementById('mark').addEventListener('click', mark);
    document.getElementById('pad').addEventListener('pointerdown', function (e) { e.preventDefault(); mark(); });
    document.getElementById('undo').addEventListener('click', function () { if (cur > 0) { cur--; times[cur] = null; paint(); } });
    document.getElementById('rate').addEventListener('change', function (e) { if (ready) player.setPlaybackRate(parseFloat(e.target.value)); });
    document.getElementById('save').addEventListener('click', function () {
        if (times.some(function (t) { return t === null; })) { say('Mark every line before saving.'); return; }
        say('Saving...');
        send(LINES.map(function (x, i) { return { t: times[i], x: x }; }), function (err) { say(err || 'Saved. Open the song page to see the Karaoke button.'); });
    });
    document.getElementById('clear').addEventListener('click', function () {
        if (!confirm('Remove karaoke timing from this song?')) return;
        send([], function (err) { if (!err) { times = times.map(function () { return null; }); cur = 0; paint(); } say(err || 'Karaoke removed.'); });
    });
    document.addEventListener('keydown', function (e) {
        if (e.code === 'Space' && !/^(BUTTON|SELECT|INPUT|TEXTAREA)$/.test(e.target.tagName)) { e.preventDefault(); mark(); }
    });

    function live() {
        if (!player || !player.getCurrentTime) return;
        var t = player.getCurrentTime() + 0.05, idx = -1;
        for (var k = 0; k < times.length; k++) { if (times[k] !== null && times[k] <= t) idx = k; }
        LINES.forEach(function (x, k) { document.getElementById('r' + k).classList.toggle('live', k === idx); });
    }
    window.onYouTubeIframeAPIReady = function () {
        player = new YT.Player('player', {
            videoId: VID, host: 'https://www.youtube-nocookie.com', playerVars: { rel: 0, playsinline: 1 },
            events: {
                onReady: function () { ready = true; },
                onStateChange: function (e) { clearInterval(timer); if (e.data === 1) timer = setInterval(live, 200); }
            }
        });
    };
    var s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(s);
    build();
})();
</script>
@endif
</body>
</html>
