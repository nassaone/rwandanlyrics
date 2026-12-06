<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,follow">
<meta name="theme-color" content="#0b0a08">
<title>{{ $song->title }} karaoke lyrics - Vocal Vibes Nation</title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
*{box-sizing:border-box}
html,body{margin:0;height:100%;background:#0b0a08;color:#f5efe3;font-family:'Outfit',system-ui,-apple-system,'Segoe UI',sans-serif}
body{overflow:hidden;position:relative}
.bg{position:fixed;inset:-40px;background-size:cover;background-position:center;filter:blur(38px) saturate(1.3);opacity:.55;transform:scale(1.1)}
.shade{position:fixed;inset:0;background:linear-gradient(to bottom,rgba(11,10,8,.88),rgba(11,10,8,.5) 40%,rgba(11,10,8,.92))}
.top{position:fixed;left:0;right:0;top:calc(46px + env(safe-area-inset-top));z-index:5;display:flex;gap:12px;align-items:center;padding:6px 16px 12px;background:linear-gradient(to bottom,rgba(11,10,8,.92),rgba(11,10,8,0))}
.brand{position:fixed;left:0;right:0;top:0;z-index:6;display:flex;align-items:center;justify-content:center;gap:10px;height:calc(46px + env(safe-area-inset-top));padding-top:env(safe-area-inset-top);background:rgba(11,10,8,.92);border-bottom:1px solid rgba(230,176,74,.28)}
.brand img{border-radius:7px;display:block}
.wm{font-family:'Cormorant Garamond',Georgia,serif;font-size:1.6rem;font-weight:600;color:#f5efe3;letter-spacing:.01em;white-space:nowrap}
.wm em{font-style:normal;color:#e6b04a}
.back{flex:none;display:grid;place-items:center;width:40px;height:40px;border-radius:50%;border:1px solid rgba(245,239,227,.25);color:#f5efe3;text-decoration:none;font-size:20px}
.meta{min-width:0;flex:1}
.meta b{display:block;font-size:1.05rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.meta span{display:block;color:#e6b04a;font-size:.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.vid{width:min(38vw,176px);aspect-ratio:16/9;border-radius:10px;overflow:hidden;background:#000;flex:none;border:1px solid rgba(230,176,74,.45)}
.vid iframe,#player{width:100%;height:100%;display:block}
#scroller{position:fixed;inset:0;overflow-y:auto;z-index:1;padding:calc(156px + env(safe-area-inset-top)) 24px 48vh;-webkit-overflow-scrolling:touch;scrollbar-width:none}
#scroller::-webkit-scrollbar{display:none}
.wrap{max-width:720px;margin:0 auto}
.l{margin:0 0 .55em;font-size:clamp(1.55rem,6.4vw,2.7rem);line-height:1.22;font-weight:700;opacity:.32;transform-origin:left center;transition:opacity .35s,transform .35s,color .35s,text-shadow .35s;cursor:pointer}
.l.next{opacity:.55}
.l.on{opacity:1;color:#e6b04a;transform:scale(1.05);text-shadow:0 0 28px rgba(230,176,74,.45)}
.mark{position:fixed;left:0;right:0;width:max-content;max-width:calc(100vw - 24px);margin:0 auto;bottom:calc(16px + env(safe-area-inset-bottom));z-index:6;display:flex;align-items:center;gap:9px;padding:8px 18px 8px 10px;border-radius:999px;background:rgba(11,10,8,.96);border:1px solid rgba(230,176,74,.7);color:#f5efe3;font-size:1rem;font-weight:600;white-space:nowrap;pointer-events:none;box-shadow:0 8px 30px rgba(0,0,0,.55)}
.mark img{width:28px;height:28px;border-radius:7px;display:block}
.mark b{color:#e6b04a;font-weight:700}
#start{position:fixed;inset:0;z-index:9;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:18px;background:rgba(11,10,8,.74);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);text-align:center;padding:24px}
#start button{width:96px;height:96px;border-radius:50%;border:0;background:#e6b04a;color:#17120a;display:grid;place-items:center;box-shadow:0 0 0 12px rgba(230,176,74,.22),0 20px 50px rgba(0,0,0,.5);cursor:pointer}
#start h1{margin:0;font-size:1.6rem}
#start p{margin:0;color:#cfc6b4;font-size:.95rem}
@media (prefers-reduced-motion:reduce){.l{transition:none}}
</style>
</head>
<body>
<div class="bg" style="background-image:url('https://i.ytimg.com/vi/{{ $song->youtube_id }}/hqdefault.jpg')"></div>
<div class="shade"></div>

<div class="brand"><img src="/favicon-96.png" alt="" width="30" height="30"><span class="wm">Vocal Vibes <em>Nation</em></span></div>

<div class="top">
    <a class="back" href="{{ route('songs.show', $song->slug) }}" aria-label="Back to the lyrics page">&larr;</a>
    <div class="meta"><b>{{ $song->title }}</b><span>{{ $artistNames }}</span></div>
    <div class="vid"><div id="player"></div></div>
</div>

<div id="scroller"><div class="wrap"><div id="lines"></div></div></div>
<div class="mark"><img src="/favicon-96.png" alt=""><span>vocalvibesnation<b>.online</b></span></div>

<div id="start">
    <button type="button" id="go" aria-label="Start karaoke">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
    </button>
    <h1>{{ $song->title }}</h1>
    <p>Tap play. The lyrics light up as the song plays.</p>
</div>

<script>
(function () {
    var LINES = {{ \Illuminate\Support\Js::from($lines) }};
    var VID = {{ \Illuminate\Support\Js::from($song->youtube_id) }};
    var box = document.getElementById('lines'), sc = document.getElementById('scroller');
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var player = null, ready = false, want = false, active = -1, timer = null, wake = null;

    LINES.forEach(function (l, i) {
        var p = document.createElement('p');
        p.className = 'l';
        p.textContent = l.x;
        p.addEventListener('click', function () { seek(i); });
        box.appendChild(p);
    });
    var els = box.children;

    function setActive(i) {
        if (i === active) return;
        active = i;
        for (var k = 0; k < els.length; k++) {
            els[k].className = 'l' + (k === i ? ' on' : (k === i + 1 ? ' next' : ''));
        }
        if (i >= 0) {
            var el = els[i];
            var top = el.offsetTop - sc.clientHeight * 0.36 + el.offsetHeight / 2;
            sc.scrollTo({ top: Math.max(0, top), behavior: reduce ? 'auto' : 'smooth' });
        }
    }
    function tick() {
        if (!player || !player.getCurrentTime) return;
        var t = player.getCurrentTime() + 0.12, idx = -1;
        for (var k = 0; k < LINES.length; k++) { if (LINES[k].t <= t) idx = k; else break; }
        setActive(idx);
    }
    function seek(i) {
        if (!ready) return;
        player.seekTo(LINES[i].t, true);
        player.playVideo();
        setActive(i);
    }
    function keepAwake() {
        try { if (navigator.wakeLock) navigator.wakeLock.request('screen').then(function (w) { wake = w; }).catch(function () {}); } catch (e) {}
    }

    document.getElementById('go').addEventListener('click', function () {
        want = true;
        document.getElementById('start').style.display = 'none';
        if (ready) player.playVideo();
        keepAwake();
    });

    window.onYouTubeIframeAPIReady = function () {
        player = new YT.Player('player', {
            videoId: VID,
            host: 'https://www.youtube-nocookie.com',
            playerVars: { rel: 0, playsinline: 1, modestbranding: 1 },
            events: {
                onReady: function () { ready = true; if (want) player.playVideo(); },
                onStateChange: function (e) {
                    clearInterval(timer);
                    if (e.data === 1) { timer = setInterval(tick, 150); }
                    tick();
                }
            }
        });
    };
    var s = document.createElement('script');
    s.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(s);
})();
</script>
</body>
</html>
