#!/usr/bin/env python3
"""Vibe-V brand mark: gold sound-wave bars forming a V, on obsidian."""
import json, re, sys
from pathlib import Path
from PIL import Image, ImageDraw

GOLD, OBS = (216, 165, 69), (12, 13, 12)
HEX_G, HEX_O = "#d8a545", "#0c0d0c"
ROOT = Path(__file__).resolve().parent.parent
PUB = ROOT / "public"

def geom(n, w, gap, hmax, hmin, size):
    tot = n * w + (n - 1) * gap
    x0, mid, out = (size - tot) / 2, (n - 1) / 2, []
    for i in range(n):
        h = hmin + (hmax - hmin) * abs(i - mid) / mid
        out.append((x0 + i * (w + gap), (size - h) / 2, w, h))
    return out

BIG = geom(5, 14, 8, 84, 30, 128)   # icons
LOGO = geom(7, 10, 6, 78, 26, 128)  # logo mark

def svg_icon(rx=28):
    r = "".join(f'<rect x="{x:g}" y="{y:g}" width="{w}" height="{h:g}" rx="{w/2}" fill="{HEX_G}"/>' for x, y, w, h in BIG)
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128"><rect width="128" height="128" rx="{rx}" fill="{HEX_O}"/>{r}</svg>\n'

def png(px, rounded=True):
    s = 8; N = px * s; k = N / 128
    im = Image.new("RGBA", (N, N), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.rounded_rectangle((0, 0, N - 1, N - 1), radius=28 * k if rounded else 0, fill=OBS + (255,))
    for x, y, w, h in BIG:
        d.rounded_rectangle((x * k, y * k, (x + w) * k, (y + h) * k), radius=w / 2 * k, fill=GOLD + (255,))
    return im.resize((px, px), Image.LANCZOS)

(PUB / "favicon.svg").write_text(svg_icon())
png(96).save(PUB / "favicon-96.png")
png(192).save(PUB / "icon-192.png")
png(512).save(PUB / "icon-512.png")
png(180, rounded=False).save(PUB / "apple-touch-icon.png")
png(256).save(PUB / "favicon.ico", sizes=[(16, 16), (32, 32), (48, 48)])

bars = "".join(f'<rect x="{x:g}" y="{y:g}" width="{w}" height="{h:g}" rx="{w/2}"/>' for x, y, w, h in LOGO)
(ROOT / "resources/views/components").mkdir(parents=True, exist_ok=True)
(ROOT / "resources/views/components/logo-mark.blade.php").write_text(
    f'<svg {{{{ $attributes->merge([\'class\' => \'h-6 w-auto text-accent-600\']) }}}} viewBox="9 23 110 82" fill="currentColor" aria-hidden="true">{bars}</svg>\n')

wm = PUB / "site.webmanifest"
try: m = json.loads(wm.read_text())
except Exception: m = {}
m.update({"name": m.get("name", "Vocal Vibes Nation"), "short_name": m.get("short_name", "Vocal Vibes"),
          "background_color": HEX_O, "theme_color": HEX_O, "display": m.get("display", "standalone"),
          "icons": [{"src": "/icon-192.png", "sizes": "192x192", "type": "image/png"},
                    {"src": "/icon-512.png", "sizes": "512x512", "type": "image/png", "purpose": "any maskable"}]})
wm.write_text(json.dumps(m, indent=2) + "\n")

lay = ROOT / "resources/views/layouts/app.blade.php"
t = lay.read_text(); t = t.replace("?v=2", "?v=3")
pat = re.compile(r'(?<!</span>)Vocal Vibes\s*<span[^>]*>Nation</span>')
n = 0
if 'x-logo-mark' not in t:
    t, n = pat.subn(lambda m: '<span class="inline-flex items-center gap-2"><x-logo-mark class="h-6 w-auto text-accent-600" />' + m.group(0) + '</span>', t)
lay.write_text(t)
print("wordmarks wrapped:", n)
