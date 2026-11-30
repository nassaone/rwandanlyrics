#!/usr/bin/env python3
"""Renders og-default.png and the social pack with the site's real fonts (Cormorant Garamond)."""
import sys, tempfile
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / "storage/brand"; OUT.mkdir(parents=True, exist_ok=True)
GOLD, OBS, CREAM, MUTED = (216,165,69), (12,13,12), (241,235,221), (154,149,136)
FS = ROOT / "node_modules/@fontsource"

def ttf(woff2, name):
    dst = Path(tempfile.gettempdir()) / name
    if not dst.exists():
        from fontTools.ttLib import TTFont
        f = TTFont(str(woff2)); f.flavor = None; f.save(str(dst))
    return str(dst)

try:
    SERIF = ttf(FS / "cormorant-garamond/files/cormorant-garamond-latin-600-normal.woff2", "cg600.ttf")
    SANS = ttf(FS / "outfit/files/outfit-latin-400-normal.woff2", "outfit400.ttf")
except Exception as e:
    print("font conversion failed (", e, ") - run: pip install fonttools brotli"); sys.exit(1)

S = 2  # supersample
def font(path, px): return ImageFont.truetype(path, int(px * S))

def bars(d, x, y, w, h, color=GOLD, n=7):
    bw, gap = 10, 6; tot = n*bw + (n-1)*gap; k = min(w/tot, h/78); mid = (n-1)/2
    ox = x + (w - tot*k)/2; oy = y + (h - 78*k)/2
    for i in range(n):
        bh = 26 + 52*abs(i-mid)/mid
        x0 = ox + i*(bw+gap)*k; y0 = oy + (78-bh)/2*k
        d.rounded_rectangle((x0*S, y0*S, (x0+bw*k)*S, (y0+bh*k)*S), radius=bw*k/2*S, fill=color+(255,))

def tricolor(d, cx, y, w=120, h=6):
    x = cx - w/2; segs = [(3,(216,165,69)),(1,(250,210,1)),(1,(0,161,222))]; tot = 5; cur = x
    for p, c in segs:
        sw = w*p/tot; d.rectangle((cur*S, y*S, (cur+sw)*S, (y+h)*S), fill=c+(255,)); cur += sw

def lockup(d, cx, cy, scale):
    f = font(SERIF, 86*scale); a, b = "Vocal Vibes ", "Nation"
    wa = d.textlength(a, font=f)/S; wb = d.textlength(b, font=f)/S
    mw, mh, gap = 106*1.5*scale, 78*1.5*scale, 32*scale
    total = mw + gap + wa + wb; x = cx - total/2
    bars(d, x, cy - mh/2, mw, mh)
    tx = x + mw + gap
    d.text((tx*S, cy*S), a, font=f, fill=CREAM+(255,), anchor="lm")
    d.text(((tx+wa)*S, cy*S), b, font=f, fill=GOLD+(255,), anchor="lm")

def canvas(w, h, bg=OBS+(255,)):
    im = Image.new("RGBA", (w*S, h*S), bg); return im, ImageDraw.Draw(im)
def save(im, w, h, path): im.resize((w, h), Image.LANCZOS).convert("RGB").save(path)

def banner(w, h, scale, name):
    im, d = canvas(w, h); cy = h/2
    lockup(d, w/2, cy - 40*scale, scale)
    d.text((w/2*S, (cy+55*scale)*S), "The words behind the music of Rwanda", font=font(SANS, 30*scale), fill=MUTED+(255,), anchor="mm")
    tricolor(d, w/2, cy+95*scale, 120*scale, 6*scale)
    save(im, w, h, OUT/name)

im, d = canvas(1024, 1024); bars(d, 232, 306, 560, 412); save(im, 1024, 1024, OUT/"profile-1024.png")
banner(1500, 500, 1, "cover-1500x500.png")
banner(2560, 1440, 1.5, "banner-youtube-2560x1440.png")
im, d = canvas(1800, 420); lockup(d, 900, 210, 1.5); save(im, 1800, 420, OUT/"logo-horizontal-on-dark.png")

im, d = canvas(1200, 630)
lockup(d, 600, 270, 1.0)
d.text((600*S, 365*S), "Lyrics of Rwandan and East African music", font=font(SANS, 30), fill=MUTED+(255,), anchor="mm")
tricolor(d, 600, 410, 120, 6)
d.text((600*S, 560*S), "vocalvibesnation.online", font=font(SANS, 26), fill=GOLD+(255,), anchor="mm")
save(im, 1200, 630, ROOT/"public/og-default.png")
print("done: public/og-default.png and storage/brand/*")
