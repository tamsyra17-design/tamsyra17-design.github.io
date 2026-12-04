# -*- coding: utf-8 -*-
"""2D animation for "ছোট্ট জোনাকির আলো" — procedural drawing with Pillow + numpy, piped to ffmpeg.

usage: python3 make_video.py BUILD_DIR OUT.mp4            (full render, silent video)
       python3 make_video.py BUILD_DIR --still T1 T2 ...  (PNG test frames)
"""
import json, math, os, subprocess, sys
import numpy as np
from PIL import Image, ImageDraw, ImageFilter, ImageFont

W, H, FPS = 1280, 720, 24
SS = 4
FONT_B = "/usr/share/fonts/truetype/noto/NotoSansBengali-Bold.ttf"
RNG = np.random.default_rng(11)


# ───────────────────────── drawing helpers ─────────────────────────
def to_np(img):
    return np.asarray(img.convert("RGBA"), dtype=np.float32) / 255.0


def ell(cx, cy, rx, ry, ang=0, n=56):
    t = np.linspace(0, 2 * np.pi, n, endpoint=False)
    x, y = rx * np.cos(t), ry * np.sin(t)
    a = math.radians(ang)
    ca, sa = math.cos(a), math.sin(a)
    return [(cx + xi * ca - yi * sa, cy + xi * sa + yi * ca) for xi, yi in zip(x, y)]


class Cv:
    """Supersampled RGBA canvas working in base-pixel coordinates."""

    def __init__(self, w, h, ss=SS):
        self.w, self.h, self.ss = w, h, ss
        self.img = Image.new("RGBA", (int(w * ss), int(h * ss)), (0, 0, 0, 0))
        self.d = ImageDraw.Draw(self.img)

    def P(self, pts):
        return [(x * self.ss, y * self.ss) for x, y in pts]

    def e(self, cx, cy, rx, ry, fill, ang=0):
        self.d.polygon(self.P(ell(cx, cy, rx, ry, ang)), fill=fill)

    def c(self, cx, cy, r, fill):
        self.e(cx, cy, r, r, fill)

    def poly(self, pts, fill):
        self.d.polygon(self.P(pts), fill=fill)

    def line(self, pts, fill, w):
        self.d.line(self.P(pts), fill=fill, width=max(1, int(w * self.ss)), joint="curve")

    def arc(self, cx, cy, rx, ry, a0, a1, fill, w):
        s = self.ss
        self.d.arc([(cx - rx) * s, (cy - ry) * s, (cx + rx) * s, (cy + ry) * s], a0, a1, fill=fill, width=max(1, int(w * s)))

    def rect(self, x0, y0, x1, y1, fill, r=0):
        s = self.ss
        if r:
            self.d.rounded_rectangle([x0 * s, y0 * s, x1 * s, y1 * s], r * s, fill=fill)
        else:
            self.d.rectangle([x0 * s, y0 * s, x1 * s, y1 * s], fill=fill)

    def layer(self):
        """Draw semi-transparent things on a fresh layer, then composite with .merge()."""
        lyr = Cv(self.w, self.h, self.ss)
        return lyr

    def merge(self, lyr):
        self.img = Image.alpha_composite(self.img, lyr.img)
        self.d = ImageDraw.Draw(self.img)

    def done(self):
        return to_np(self.img.resize((int(self.w), int(self.h)), Image.LANCZOS))


def mix(c1, c2, t):
    return tuple(int(a + (b - a) * t) for a, b in zip(c1, c2))


# ───────────────────────── compositing ─────────────────────────
def blit(fr, spr, x, y, alpha=1.0):
    """Alpha-blend RGBA float sprite centred at (x, y)."""
    if alpha <= 0.002:
        return
    FH, FW = fr.shape[:2]
    h, w = spr.shape[:2]
    x0, y0 = int(round(x - w / 2)), int(round(y - h / 2))
    fx0, fy0, fx1, fy1 = max(x0, 0), max(y0, 0), min(x0 + w, FW), min(y0 + h, FH)
    if fx0 >= fx1 or fy0 >= fy1:
        return
    s = spr[fy0 - y0:fy1 - y0, fx0 - x0:fx1 - x0]
    a = s[..., 3:4] * alpha
    reg = fr[fy0:fy1, fx0:fx1]
    reg *= (1 - a)
    reg += s[..., :3] * a


_cache = {}


def sp(name, sx=1.0, sy=None, flip=False):
    sy = sx if sy is None else sy
    key = (name, round(sx, 2), round(sy, 2), flip)
    if key not in _cache:
        img = Image.fromarray((np.clip(SPR[name], 0, 1) * 255).astype(np.uint8), "RGBA")
        if flip:
            img = img.transpose(Image.FLIP_LEFT_RIGHT)
        if key[1] != 1 or key[2] != 1:
            img = img.resize((max(1, int(img.width * key[1])), max(1, int(img.height * key[2]))), Image.LANCZOS)
        _cache[key] = to_np(img)
    return _cache[key]


_g = {}


def glow_spr(r):
    r = max(2, int(r))
    if r not in _g:
        yy, xx = np.mgrid[-r:r + 1, -r:r + 1] / r
        d2 = xx ** 2 + yy ** 2
        _g[r] = (np.exp(-d2 * 4.5) * (d2 < 1)).astype(np.float32)
    return _g[r]


def _region(shape, x, y, r):
    FH, FW = shape[:2]
    x0, y0 = int(round(x)) - r, int(round(y)) - r
    fx0, fy0, fx1, fy1 = max(x0, 0), max(y0, 0), min(x0 + 2 * r + 1, FW), min(y0 + 2 * r + 1, FH)
    if fx0 >= fx1 or fy0 >= fy1:
        return None
    return (slice(fy0, fy1), slice(fx0, fx1)), (slice(fy0 - y0, fy1 - y0), slice(fx0 - x0, fx1 - x0))


def add_glow(fr, x, y, r, color, k):
    g = glow_spr(r)
    reg = _region(fr.shape, x, y, g.shape[0] // 2)
    if reg:
        fr[reg[0]] += g[reg[1]][..., None] * (np.asarray(color, np.float32) * k)


def add_mask(m, x, y, r, k):
    g = glow_spr(r)
    reg = _region(m.shape, x, y, g.shape[0] // 2)
    if reg:
        m[reg[0]] += g[reg[1]] * k


def light(fr, ambient, lights, tint=(0.75, 0.85, 1.15)):
    """Darken the frame except where lights shine. lights: (x, y, r, k)."""
    m = np.full(fr.shape[:2], ambient, np.float32)
    for (x, y, r, k) in lights:
        add_mask(m, x, y, r, k)
    np.clip(m, 0, 1.0, out=m)
    tint = np.asarray(tint, np.float32)
    # dark parts get a moonlit blue tint, lit parts keep true colour
    col = tint + (1 - tint) * m[..., None]
    fr *= m[..., None] * col


def firefly_glow(fr, x, y, k=1.0, big=1.0):
    add_glow(fr, x, y, 70 * big, (0.55, 0.65, 0.18), 0.45 * k)
    add_glow(fr, x, y, 16 * big, (1.0, 1.0, 0.6), 0.9 * k)


def ease(t):
    t = min(max(t, 0.0), 1.0)
    return t * t * (3 - 2 * t)


def lerp(a, b, t):
    return a + (b - a) * t


# ───────────────────────── characters ─────────────────────────
DARK = (45, 28, 20, 255)


def make_firefly(face="happy", wing=0, body=(95, 62, 40)):
    cv = Cv(100, 100)
    wl = cv.layer()
    wc = (205, 230, 255, 150)
    if wing == 0:
        wl.e(42, 24, 10, 23, wc, -28); wl.e(55, 22, 9, 21, wc, 18)
    else:
        wl.e(34, 36, 23, 9, wc, -12); wl.e(52, 33, 21, 8, wc, 8)
    cv.merge(wl)
    cv.e(30, 60, 19, 15, (255, 238, 110, 255), -20)
    cv.e(26, 57, 10, 7, (255, 255, 215, 255), -20)
    for a, b in [((44, 62), (39, 73)), ((50, 63), (50, 74)), ((56, 62), (61, 72))]:
        cv.line([a, b], (60, 40, 25, 255), 2)
    cv.e(48, 52, 16, 12, body + (255,))
    head = (130, 85, 55)
    cv.line([(62, 32), (55, 13)], (60, 40, 25, 255), 2); cv.c(55, 13, 3.2, (255, 220, 120, 255))
    cv.line([(71, 32), (79, 14)], (60, 40, 25, 255), 2); cv.c(79, 14, 3.2, (255, 220, 120, 255))
    cv.c(67, 44, 16, head + (255,))
    blush = mix(head, (255, 120, 140), 0.55) + (255,)
    cv.c(58, 51, 3.4, blush); cv.c(78, 51, 3.4, blush)
    if face == "laugh":
        cv.arc(62, 43, 5, 4, 200, 340, DARK, 2.2); cv.arc(74, 43, 5, 4, 200, 340, DARK, 2.2)
        cv.e(68, 52, 6, 5, (120, 30, 40, 255)); cv.rect(61, 46, 75, 51.5, head + (255,))
        cv.e(68, 55, 3, 1.6, (230, 90, 100, 255))
    else:
        for ex in (62, 74):
            cv.c(ex, 42, 6, (255, 255, 255, 255)); cv.c(ex + 1, 43, 3.6, DARK); cv.c(ex + 2, 41.5, 1.4, (255, 255, 255, 255))
        if face == "sad":
            cv.line([(56, 37), (64, 33.5)], DARK, 1.8); cv.line([(80, 37), (72, 33.5)], DARK, 1.8)
            cv.arc(68, 56, 4.5, 3.5, 200, 340, DARK, 1.8)
        else:
            cv.arc(68, 49, 5, 4, 20, 160, DARK, 1.8)
    return cv.done()


def make_rabbit(face="happy", fur=(238, 238, 244), inner=(255, 182, 193), mother=False):
    cv = Cv(200, 200)
    shade = mix(fur, (150, 150, 175), 0.25) + (255,)
    F = fur + (255,)
    droop = face == "cry"
    for base, up_ang, d_ang in [((110, 64), -14, -78), ((138, 62), 12, -52)]:
        a = d_ang if droop else up_ang
        r = math.radians(a)
        cx, cy = base[0] + math.sin(r) * 30, base[1] - math.cos(r) * 30
        cv.e(cx, cy, 12, 35, F, a)
        cv.e(cx + math.sin(r) * 2, cy - math.cos(r) * 2, 6, 26, inner + (255,), a)
    if mother:
        for k in range(5):
            aa = k * 72
            cv.c(150 + 6 * math.cos(math.radians(aa)), 40 + 6 * math.sin(math.radians(aa)), 5, (255, 150, 190, 255))
        cv.c(150, 40, 3.5, (255, 220, 90, 255))
    cv.c(56, 150, 17, (255, 255, 255, 255))
    cv.e(96, 142, 50, 43, F)
    cv.e(84, 180, 32, 12, shade)
    cv.e(132, 182, 15, 9, F)
    cv.e(98, 150, 30, 26, mix(fur, (255, 255, 255), 0.5) + (255,))  # belly
    cv.c(125, 92, 39, F)
    blush = mix(fur, (255, 130, 150), 0.45) + (255,)
    cv.e(104, 108, 8, 5, blush); cv.e(150, 108, 8, 5, blush)
    if face == "cry":
        cv.arc(114, 92, 7, 6, 190, 350, DARK, 3); cv.arc(138, 92, 7, 6, 190, 350, DARK, 3)
        cv.line([(106, 80), (117, 76)], DARK, 2.2); cv.line([(146, 80), (135, 76)], DARK, 2.2)
        cv.e(126, 115, 7, 6, (110, 35, 45, 255))
        tl = cv.layer()
        tl.e(110, 106, 3.5, 9, (120, 190, 255, 200)); tl.e(142, 106, 3.5, 9, (120, 190, 255, 200))
        cv.merge(tl)
    else:
        for ex in (113, 139):
            cv.c(ex, 88, 8.5, DARK); cv.c(ex + 2.5, 85, 3, (255, 255, 255, 255)); cv.c(ex - 2, 91.5, 1.4, (255, 255, 255, 255))
        if mother:
            cv.line([(103, 82), (98, 78)], DARK, 1.8); cv.line([(149, 82), (154, 78)], DARK, 1.8)
        if face == "sad":
            cv.line([(105, 76), (117, 72)], DARK, 2); cv.line([(147, 76), (135, 72)], DARK, 2)
            cv.arc(126, 118, 5, 4, 200, 340, DARK, 2)
        else:
            cv.arc(121.5, 108, 4.5, 4.5, 10, 170, DARK, 2); cv.arc(130.5, 108, 4.5, 4.5, 10, 170, DARK, 2)
    cv.e(126, 101, 5, 3.6, (240, 110, 130, 255))
    return cv.done()


def make_heart(col=(255, 90, 120)):
    cv = Cv(40, 40)
    cv.c(13, 14, 9, col + (255,)); cv.c(27, 14, 9, col + (255,))
    cv.poly([(4.5, 17), (35.5, 17), (20, 35)], col + (255,))
    cv.c(11, 11, 2.5, (255, 220, 230, 255))
    return cv.done()


def make_cloud(seed, w=520, h=220, col=(52, 56, 82)):
    r = np.random.default_rng(seed)
    cv = Cv(w, h, 2)
    for _ in range(14):
        x = r.uniform(0.18, 0.82) * w; y = r.uniform(0.45, 0.7) * h; rr = r.uniform(0.13, 0.22) * w * 0.7
        cv.c(x, y, rr, col + (255,))
    cv.rect(0.15 * w, 0.6 * h, 0.85 * w, 0.78 * h, col + (255,), 30)
    img = cv.img.filter(ImageFilter.GaussianBlur(6))
    return to_np(img.resize((w, h), Image.LANCZOS)) * np.array([1, 1, 1, 0.97], np.float32)


def make_moon(face=False, r=60):
    cv = Cv(2 * r + 4, 2 * r + 4)
    c = r + 2
    cv.c(c, c, r, (255, 246, 205, 255))
    cv.c(c - r * 0.35, c + r * 0.3, r * 0.14, (240, 228, 180, 255)); cv.c(c + r * 0.4, c - r * 0.35, r * 0.1, (240, 228, 180, 255))
    if face:
        cv.arc(c - r * 0.32, c - r * 0.05, r * 0.16, r * 0.12, 200, 340, (150, 120, 70, 255), 3)
        cv.arc(c + r * 0.32, c - r * 0.05, r * 0.16, r * 0.12, 200, 340, (150, 120, 70, 255), 3)
        cv.arc(c, c + r * 0.2, r * 0.3, r * 0.22, 20, 160, (150, 120, 70, 255), 3.5)
        cv.e(c - r * 0.55, c + r * 0.25, r * 0.12, r * 0.08, (255, 200, 180, 255)); cv.e(c + r * 0.55, c + r * 0.25, r * 0.12, r * 0.08, (255, 200, 180, 255))
    return cv.done()


def make_text(txt, size, col=(255, 236, 150), stroke=(60, 40, 10)):
    font = ImageFont.truetype(FONT_B, size)
    tmp = ImageDraw.Draw(Image.new("RGBA", (10, 10)))
    bb = tmp.textbbox((0, 0), txt, font=font, stroke_width=4)
    w, h = bb[2] - bb[0] + 60, bb[3] - bb[1] + 60
    img = Image.new("RGBA", (w, h), (0, 0, 0, 0))
    ImageDraw.Draw(img).text((30 - bb[0], 30 - bb[1]), txt, font=font, fill=col + (255,), stroke_width=4, stroke_fill=stroke + (255,))
    gl = np.asarray(img.split()[3].filter(ImageFilter.GaussianBlur(14)), np.float32) / 255.0
    return to_np(img), gl


def make_bubble(txt, size=40):
    font = ImageFont.truetype(FONT_B, size)
    tmp = ImageDraw.Draw(Image.new("RGBA", (10, 10)))
    bb = tmp.textbbox((0, 0), txt, font=font)
    tw, th = bb[2] - bb[0], bb[3] - bb[1]
    w, h = tw + 60, th + 70
    cv = Cv(w, h)
    cv.rect(3, 3, w - 3, h - 25, (60, 40, 20, 255), 22)
    cv.rect(6, 6, w - 6, h - 28, (255, 252, 235, 255), 20)
    cv.poly([(w * 0.25, h - 30), (w * 0.38, h - 30), (w * 0.2, h - 3)], (60, 40, 20, 255))
    cv.poly([(w * 0.26, h - 31), (w * 0.36, h - 31), (w * 0.22, h - 9)], (255, 252, 235, 255))
    img = cv.img.resize((w, h), Image.LANCZOS)
    ImageDraw.Draw(img).text(((w - tw) / 2 - bb[0], (h - 25 - th) / 2 - bb[1]), txt, font=font, fill=(150, 60, 20, 255))
    return to_np(img)


def make_ripple(r):
    cv = Cv(2 * r + 6, r + 6, 2)
    cv.arc(r + 3, (r + 6) / 2, r, r * 0.28, 0, 360, (190, 210, 255, 160), 2)
    return cv.done()


# ───────────────────────── backgrounds ─────────────────────────
def sky(w, h, top=(0.02, 0.04, 0.13), bot=(0.10, 0.12, 0.30)):
    t = np.linspace(0, 1, h, dtype=np.float32)[:, None, None]
    return (np.array(top, np.float32) * (1 - t) + np.array(bot, np.float32) * t) * np.ones((1, w, 1), np.float32)


def stars(fr, n, ymax, seed):
    r = np.random.default_rng(seed)
    for _ in range(n):
        add_glow(fr, r.uniform(0, fr.shape[1]), r.uniform(0, ymax), r.uniform(2, 4), (1, 1, 0.9), r.uniform(0.3, 0.9))


def bamboo(cv, x, base_y, height, w, col, node, leaf, r, lean=0):
    top = base_y - height
    cv.poly([(x - w / 2, base_y), (x + w / 2, base_y), (x + w / 2 + lean, top), (x - w / 2 + lean, top)], col)
    y = base_y - r.uniform(40, 70)
    while y > top + 20:
        f = (base_y - y) / height
        xx = x + lean * f
        cv.rect(xx - w / 2 - 1.5, y - 2.5, xx + w / 2 + 1.5, y + 2.5, node)
        if r.random() < 0.5:
            for _ in range(r.integers(2, 5)):
                a = r.uniform(12, 55)
                a = a if r.random() < 0.5 else 180 - a
                L = r.uniform(28, 50)
                cv.e(xx + math.cos(math.radians(a)) * L / 2, y + math.sin(math.radians(a)) * L / 2, L / 2, 4.5, leaf, a)
        y -= r.uniform(55, 85)


def bamboo_row(cv, x0, x1, base_y, hmin, hmax, wid, col, node, leaf, seed, step=(40, 90)):
    r = np.random.default_rng(seed)
    x = x0
    while x < x1:
        bamboo(cv, x, base_y, r.uniform(hmin, hmax), wid * r.uniform(0.8, 1.2), col, node, leaf, r, r.uniform(-25, 25))
        x += r.uniform(*step)


def hills(cv, w, y, amp, col, seed, h):
    r = np.random.default_rng(seed)
    ph, f = r.uniform(0, 6), r.uniform(0.004, 0.008)
    pts = [(x, y + amp * math.sin(x * f + ph) + amp * 0.4 * math.sin(x * f * 2.7 + ph * 2)) for x in range(0, int(w) + 21, 20)]
    cv.poly(pts + [(w + 20, h), (0, h)], col)
    return pts


def grass(cv, pts, col, seed, step=9, hmax=16):
    r = np.random.default_rng(seed)
    for (x, y) in pts:
        for k in range(3):
            xx = x + r.uniform(0, 20)
            hh = r.uniform(5, hmax)
            cv.poly([(xx - 3, y + 4), (xx + 3, y + 4), (xx + r.uniform(-5, 5), y - hh)], col)


def hut(cv, x, y, s, wall=(30, 22, 30, 255), roof=(22, 16, 22, 255)):
    cv.rect(x - 40 * s, y - 45 * s, x + 40 * s, y, wall)
    cv.poly([(x - 60 * s, y - 40 * s), (x + 60 * s, y - 40 * s), (x + 28 * s, y - 88 * s), (x - 28 * s, y - 88 * s)], roof)
    cv.rect(x + 8 * s, y - 32 * s, x + 28 * s, y - 14 * s, (255, 200, 95, 255))
    cv.rect(x - 26 * s, y - 34 * s, x - 8 * s, y, (15, 10, 12, 255))


def bg_forest(w=W, moon=(1040, 120), village=False, seed=1):
    fr = sky(w, H)
    stars(fr, int(110 * w / W), 420, seed)
    add_glow(fr, moon[0], moon[1], 190, (0.35, 0.35, 0.3), 0.6)
    blit(fr, make_moon(), moon[0], moon[1])
    cv = Cv(w, H, 2)
    bamboo_row(cv, -20, w + 20, 560, 300, 460, 13, (22, 40, 52, 255), (30, 52, 64, 255), (26, 48, 60, 255), seed + 1)
    p = hills(cv, w, 540, 14, (16, 34, 38, 255), seed + 2, H)
    if village:
        for hx, s in [(170, 0.9), (330, 0.7), (460, 0.8)]:
            hut(cv, hx, 548, s)
    bamboo_row(cv, -40, w + 40, 640, 380, 620, 20, (10, 24, 22, 255), (16, 34, 30, 255), (14, 32, 26, 255), seed + 3, (110, 260))
    p2 = hills(cv, w, 620, 10, (8, 22, 18, 255), seed + 4, H)
    grass(cv, p2, (14, 36, 26, 255), seed + 5)
    blit(fr, cv.done(), w / 2, H / 2)
    if village:
        for hx, s in [(170, 0.9), (330, 0.7), (460, 0.8)]:
            add_glow(fr, hx + 18 * s, 548 - 23 * s, 40, (1, 0.7, 0.3), 0.5)
    return np.clip(fr, 0, 1), p2


def bg_pond():
    fr = sky(W, H)
    stars(fr, 120, 380, 21)
    moon = (300, 130)
    add_glow(fr, moon[0], moon[1], 200, (0.35, 0.35, 0.3), 0.6)
    blit(fr, make_moon(), *moon)
    cv = Cv(W, H, 2)
    bamboo_row(cv, -20, W + 20, 470, 160, 300, 10, (20, 38, 50, 255), (28, 50, 62, 255), (24, 45, 58, 255), 22, (35, 80))
    cv.rect(0, 462, W, 476, (14, 30, 34, 255))
    blit(fr, cv.done(), W / 2, H / 2)
    t = np.linspace(0, 1, H - 472, dtype=np.float32)[:, None, None]
    fr[472:] = np.array((0.05, 0.09, 0.20)) * (1 - t) + np.array((0.02, 0.04, 0.10)) * t
    cv = Cv(W, H, 2)
    for (x, y, rx, ry) in [(1050, 620, 70, 20), (180, 660, 80, 22), (930, 520, 45, 12)]:
        cv.e(x, y, rx, ry, (30, 92, 60, 255)); cv.poly([(x, y), (x + rx, y - ry * 0.5), (x + rx, y + ry * 0.4)], (0, 0, 0, 0))
    # lotus flower
    for k, a in enumerate([-50, -25, 0, 25, 50]):
        cv.e(1000 + a * 0.5, 595 - 18 + abs(a) * 0.15, 9, 22, (255, 150, 185, 255), a)
    cv.e(1000, 600, 22, 7, (40, 110, 70, 255))
    # reeds bottom-left & right
    r = np.random.default_rng(5)
    for x in list(r.uniform(0, 140, 14)) + list(r.uniform(1160, 1280, 12)):
        hgt = r.uniform(110, 230)
        cv.line([(x, H), (x + r.uniform(-15, 15), H - hgt)], (12, 30, 24, 255), 4)
        if r.random() < 0.5:
            cv.e(x, H - hgt + 10, 4, 18, (50, 32, 22, 255))
    blit(fr, cv.done(), W / 2, H / 2)
    return np.clip(fr, 0, 1), moon


def big_leaf():
    cv = Cv(240, 70)
    cv.e(120, 35, 110, 30, (36, 110, 66, 255))
    cv.e(120, 30, 96, 20, (52, 135, 80, 255))
    cv.poly([(120, 35), (232, 18), (232, 55)], (0, 0, 0, 0))
    for a in range(0, 360, 40):
        cv.line([(120, 35), (120 + 90 * math.cos(math.radians(a)), 35 + 22 * math.sin(math.radians(a)))], (30, 95, 58, 255), 1.5)
    return cv.done()


def world_layers(width):
    """Wide journey world: far layer (opaque) and near layer (RGBA) with path."""
    far = sky(width // 2 + W, H)
    stars(far, 200, 400, 31)
    cv = Cv(far.shape[1], H, 2)
    bamboo_row(cv, -20, far.shape[1] + 20, 540, 250, 420, 12, (22, 40, 52, 255), (30, 52, 64, 255), (26, 48, 60, 255), 32)
    hills(cv, far.shape[1], 520, 18, (16, 34, 38, 255), 33, H)
    blit(far, cv.done(), far.shape[1] / 2, H / 2)
    cv = Cv(width, H, 2)
    bamboo_row(cv, -40, width + 40, 620, 450, 700, 22, (10, 24, 22, 255), (16, 34, 30, 255), (14, 32, 26, 255), 34, (150, 320))
    pts = hills(cv, width, 585, 8, (14, 30, 22, 255), 35, H)
    cv.poly([(0, 640), (width, 640), (width, 682), (0, 682)], (92, 70, 48, 255))   # dirt path
    r = np.random.default_rng(36)
    for _ in range(int(width / 30)):
        x = r.uniform(0, width)
        cv.e(x, r.uniform(646, 676), r.uniform(4, 10), r.uniform(2, 4), (110, 88, 62, 255))
    grass(cv, pts, (18, 42, 28, 255), 37)
    grass(cv, [(x, 640) for x in range(0, width, 22)], (24, 55, 32, 255), 38, hmax=12)
    for _ in range(int(width / 160)):     # mushrooms & flowers
        x = r.uniform(0, width)
        cv.line([(x, 640), (x, 622)], (40, 90, 50, 255), 2)
        cv.c(x, 620, 5, tuple(int(v) for v in r.choice([(255, 180, 90), (240, 130, 170), (200, 170, 255)])) + (255,))
    return np.clip(far, 0, 1), cv.done()


def bg_home():
    fr, _ = bg_forest(seed=41, moon=(220, 110))
    cv = Cv(W, H, 2)
    # big tree on the right
    cv.poly([(930, H), (1280, H), (1280, 0), (1060, 0), (1050, 300), (1000, 560)], (62, 42, 30, 255))
    cv.poly([(900, H), (980, 640), (1010, 660)], (62, 42, 30, 255))
    for (x, y, r) in [(1080, 40, 120), (1200, 80, 130), (960, -10, 110)]:
        cv.c(x, y, r, (18, 48, 30, 255))
    for y in range(80, 700, 70):
        cv.line([(1090, y), (1110, y + 40)], (48, 32, 22, 255), 3)
    cv.c(1100, 600, 66, (40, 25, 16, 255))
    cv.c(1100, 600, 60, (130, 80, 45, 255))
    for x in range(1050, 1160, 20):
        cv.line([(x, 545), (x, 660)], (105, 64, 36, 255), 2.5)
    cv.rect(1030, 600, 1170, 720, (62, 42, 30, 255))
    cv.rect(1040, 600, 1160, 610, (100, 62, 36, 255))
    cv.c(1135, 600, 5, (230, 190, 90, 255))
    cv.c(1000, 455, 33, (40, 25, 16, 255)); cv.c(1000, 455, 28, (255, 205, 110, 255))
    cv.line([(972, 455), (1028, 455)], (40, 25, 16, 255), 3); cv.line([(1000, 427), (1000, 483)], (40, 25, 16, 255), 3)
    cv.e(920, 640, 110, 14, (40, 30, 22, 255))  # door step / mat area
    blit(fr, cv.done(), W / 2, H / 2)
    return fr


# ───────────────────────── sprites ─────────────────────────
SPR = {}


def build_sprites():
    for f in ("happy", "sad", "laugh"):
        for wg in (0, 1):
            SPR[f"mitu_{f}_{wg}"] = make_firefly(f, wg)
            SPR[f"ff_{f}_{wg}"] = make_firefly(f, wg, body=(70, 50, 60))
    for f in ("happy", "sad", "cry"):
        SPR[f"putu_{f}"] = make_rabbit(f)
    SPR["mom"] = make_rabbit("happy", fur=(232, 210, 182), inner=(255, 170, 170), mother=True)
    SPR["heart"] = make_heart()
    tear = Cv(8, 14); tear.e(4, 8, 3.5, 5.5, (150, 205, 255, 230)); tear.poly([(1, 7), (7, 7), (4, 0)], (150, 205, 255, 230))
    SPR["tear"] = tear.done()
    for i in range(4):
        SPR[f"cloud{i}"] = make_cloud(100 + i)
    SPR["moonface"] = make_moon(True, 95)
    SPR["title"], SPR["title_g"] = make_text("ছোট্ট জোনাকির আলো", 92)
    SPR["end"], SPR["end_g"] = make_text("সমাপ্ত", 110)
    SPR["haha"] = make_bubble("হা হা হা!")
    SPR["leaf"] = big_leaf()
    for r in (20, 40, 60, 80, 100):
        SPR[f"rip{r}"] = make_ripple(r)


def draw_text_glow(fr, name, x, y, alpha, col=(1.0, 0.8, 0.3)):
    g = SPR[name + "_g"]
    h, w = g.shape
    x0, y0 = int(x - w / 2), int(y - h / 2)
    if 0 <= x0 and x0 + w <= W and 0 <= y0 and y0 + h <= H:
        fr[y0:y0 + h, x0:x0 + w] += g[..., None] * np.array(col, np.float32) * 0.8 * alpha
    blit(fr, SPR[name], x, y, alpha)


def firefly(fr, x, y, t, face="happy", scale=1.0, kind="mitu", flip=False, glow=1.0, big=1.0, phase=0.0):
    wg = int((t * 16 + phase * 7) % 2)
    s = sp(f"{kind}_{face}_{wg}", scale, flip=flip)
    blit(fr, s, x, y)
    tx = x + (-20 if not flip else 20) * scale
    firefly_glow(fr, tx, y + 10 * scale, glow, big)


def rabbit(fr, name, x, ground, scale, flip=False, hop=0.0, squash=1.0):
    """x = centre, ground = y of feet."""
    s = sp(name, scale * (2 - squash), scale * squash, flip)
    y = ground - (190 - 100) * scale * squash - hop
    blit(fr, s, x, y)
    return y


def tears(fr, x, y, scale, t, flip=False):
    for i, (ex, side) in enumerate([(110, -1), (142, 1)]):
        for k in range(3):
            p = (t * 1.1 + k / 3 + i * 0.17) % 1
            dx = (ex - 100) * scale * (-1 if flip else 1) + side * 22 * p * scale
            blit(fr, sp("tear", scale), x + dx, y + (108 - 100) * scale + 70 * p * p * scale, 1 - p)


class Swarm:
    def __init__(self, n, seed, box, size=(0.6, 1.0)):
        r = np.random.default_rng(seed)
        x0, y0, x1, y1 = box
        self.p = [dict(x=r.uniform(x0, x1), y=r.uniform(y0, y1), ax=r.uniform(20, 60), ay=r.uniform(10, 40),
                       wx=r.uniform(0.2, 0.6), wy=r.uniform(0.3, 0.8), ph=r.uniform(0, 6.28), k=r.uniform(*size),
                       pw=r.uniform(1.5, 3.5)) for _ in range(n)]

    def pos(self, q, t):
        return (q["x"] + q["ax"] * math.sin(q["wx"] * t + q["ph"]), q["y"] + q["ay"] * math.sin(q["wy"] * t + q["ph"] * 1.7))

    def draw(self, fr, t, k=1.0, dx=0.0):
        for q in self.p:
            x, y = self.pos(q, t)
            pulse = 0.55 + 0.45 * math.sin(q["pw"] * t + q["ph"])
            firefly_glow(fr, x + dx, y, q["k"] * pulse * k, 0.55 * q["k"])

    def lights(self, t, k=0.25, dx=0.0):
        return [(self.pos(q, t)[0] + dx, self.pos(q, t)[1], 150, k) for q in self.p]


# ───────────────────────── scenes ─────────────────────────
class Ctx:
    def __init__(self, tl):
        self.L = tl["lines"]
        self.total = tl["duration"]

    def s(self, i):
        return self.L[i]["start"]

    def e(self, i):
        return self.L[i]["end"]


def scene_title(fr, g, C, A):
    fr[:] = A["forest"][0]
    A["sw1"].draw(fr, g)
    a = ease((g - 0.2) / 0.9)
    draw_text_glow(fr, "title", W / 2, 250 - 10 * (1 - a), a)
    x = lerp(-80, W + 80, g / 4.2)
    firefly(fr, x, 430 + 30 * math.sin(g * 3), g, "happy", 0.9, glow=1.2)


def scene_forest(fr, g, C, A):
    bg = A["forest_wide"]
    t0, t1 = C.s(1) - 0.6, C.e(1) + 0.6
    off = int(220 * ease((g - t0) / (t1 - t0)))
    fr[:] = bg[:, off:off + W]
    A["sw2"].draw(fr, g, dx=-off)
    # Mitu arrives on the second sentence
    tm = C.s(1) + (C.e(1) - C.s(1)) * 0.45
    p = ease((g - tm + 0.6) / 2.4)
    x, y = lerp(W + 80, 760, p), lerp(260, 430, p) + 14 * math.sin(g * 3)
    firefly(fr, x, y, g, "happy", 1.15, flip=p < 0.999 and False, glow=0.55, big=0.7)
    if p > 0.95:
        # little sparkle ring around Mitu to introduce her
        for k in range(6):
            a = g * 1.5 + k * 1.047
            add_glow(fr, x + 75 * math.cos(a), y + 45 * math.sin(a), 5, (1, 1, 0.7), 0.7)


def scene_laugh(fr, g, C, A):
    fr[:] = A["forest_close"]
    A["sw3"].draw(fr, g, 0.6)
    laughing = g > C.s(3) - 0.2
    big = [(280, 290, 0.0), (430, 200, 1.3), (250, 470, 2.4)]
    for (x, y, ph) in big:
        bob = (10 * abs(math.sin(g * 9 + ph))) if laughing else 8 * math.sin(g * 2 + ph)
        firefly(fr, x, y - bob, g, "laugh" if laughing else "happy", 1.55, kind="ff", glow=1.5, big=1.8, phase=ph)
    if laughing:
        a = ease((g - C.s(3)) / 0.3)
        blit(fr, SPR["haha"], 470, 120 + 4 * math.sin(g * 10), a)
    # Mitu with her tiny, flickering light
    flick = 0.35 + 0.15 * math.sin(g * 13) * math.sin(g * 5.3)
    face = "sad" if laughing else "happy"
    firefly(fr, 900, 400 + 10 * math.sin(g * 2.2), g, face, 1.3, flip=True, glow=flick, big=0.6)


def scene_pond(fr, g, C, A):
    fr[:] = A["pond"]
    mx = A["pond_moon"][0]
    for k in range(9):                                  # moon reflection shimmer
        y = 485 + k * 24
        w = 90 - k * 6 + 14 * math.sin(g * 2 + k)
        x = mx + 10 * math.sin(g * 1.4 + k * 0.8)
        fr[y:y + 4, int(x - w / 2):int(x + w / 2)] += np.array([0.35, 0.33, 0.25], np.float32) * (1 - k / 10)
    A["sw4"].draw(fr, g, 0.8)
    lx, ly = 690, 575
    for k in range(3):                                  # ripples around the leaf
        p = ((g * 0.35) + k / 3) % 1
        r = int(20 + p * 80) // 20 * 20 or 20
        blit(fr, sp(f"rip{min(r, 100)}", 1.6, 1.6), lx, ly + 8, (1 - p) * 0.8)
    bob = 3 * math.sin(g * 1.3)
    blit(fr, SPR["leaf"], lx, ly + bob)
    s = sp("mitu_sad_1", 1.2)
    blit(fr, s, lx + 5, ly - 40 + bob)
    firefly_glow(fr, lx - 19, ly - 28 + bob, 0.4 + 0.1 * math.sin(g * 4), 0.6)


def storm_frame(fr, g, t_in, A, cover):
    fr[:] = A["forest_moon"]
    # clouds slide over the moon (cover: 0 = clear, 1 = covered)
    mx, my = 640, 130
    for i, (sx, ex, y) in enumerate([(-500, 470, 120), (W + 500, 780, 150), (-600, 600, 60), (W + 600, 700, 230)]):
        x = lerp(sx, ex, cover) + 15 * math.sin(g * 0.5 + i)
        blit(fr, SPR[f"cloud{i}"], x, y)


def scene_storm(fr, g, C, A):
    t0 = C.s(5)
    cover = ease((g - t0 + 0.5) / 4.0)
    storm_frame(fr, g, t0, A, cover)
    amb = lerp(1.0, 0.22, ease((g - t0 - 1.5) / 4.0))
    x, y = 640 + 120 * math.sin(g * 0.6), 470 + 20 * math.sin(g * 1.7)
    light(fr, amb, [(x - 20, y + 10, 200, 0.6)])
    firefly(fr, x, y, g, "sad", 1.1, glow=0.6, big=0.8)


def scene_lost(fr, g, C, A):
    fr[:] = A["forest_dark"]
    px, ground = 470, 655
    t_mitu = C.s(6)
    p = ease((g - t_mitu - 0.3) / 3.2)
    mx = lerp(W + 100, 700, p) + 12 * math.sin(g * 1.6)
    my = lerp(300, 470, p) + 14 * math.sin(g * 2.5)
    calm = g > C.s(9) + 1.5
    if g > C.s(9) + 5.5:                                # "follow me" – Mitu moves on
        q = ease((g - C.s(9) - 5.5) / 2.5)
        mx += 140 * q; my -= 30 * q
    face = "happy" if calm else "cry"
    if not calm:
        sob = 0.03 * abs(math.sin(g * 6))
        y = rabbit(fr, f"putu_cry", px, ground, 1.0, squash=1 - sob)
        tears(fr, px, y, 1.0, g)
    else:
        rabbit(fr, "putu_happy", px, ground, 1.0, hop=12 * abs(math.sin((g - C.s(9)) * 3)) * (g < C.s(9) + 4))
    light(fr, 0.16, [(mx - 20, my + 10, 330, 1.0), (mx, my, 120, 0.4)])
    mface = "happy" if g > C.s(9) - 0.3 else "sad"
    firefly(fr, mx, my, g, mface, 1.1, flip=True, glow=1.0)


def journey_common(fr, g, C, A, amb, extra=()):
    far, near = A["world"]
    t0 = C.s(10) - 0.6
    sc = max(0.0, g - t0) * 150
    fo = int(sc * 0.3) % (far.shape[1] - W)
    fr[:] = far[:, fo:fo + W]
    blit(fr, near[:, int(sc):int(sc) + W], W / 2, H / 2) if int(sc) + W <= near.shape[1] else None
    ph = (g * 2.2) % 1
    hop = 70 * math.sin(math.pi * ph)
    squash = 1 - 0.08 * math.cos(math.pi * ph) ** 8
    rabbit(fr, "putu_happy", 430, 668, 0.85, hop=hop, squash=squash)
    mx, my = 690 + 15 * math.sin(g * 1.3), 480 + 22 * math.sin(g * 2.6)
    lights = [(mx + 20, my + 10, 340, 1.0)] + list(extra)
    light(fr, amb, lights)
    return mx, my


def scene_journey(fr, g, C, A):
    mx, my = journey_common(fr, g, C, A, 0.2)
    firefly(fr, mx, my, g, "happy", 1.0, glow=1.0)


def scene_join(fr, g, C, A):
    t0 = C.s(11)
    sw = A["join"]
    arrived = []
    for i, q in enumerate(sw):
        p = ease((g - t0 - q["delay"]) / 1.8)
        if p <= 0:
            continue
        x = lerp(q["sx"], q["tx"], p) + 18 * math.sin(g * q["w"] + q["ph"])
        y = lerp(q["sy"], q["ty"], p) + 12 * math.sin(g * q["w"] * 1.3 + q["ph"])
        arrived.append((x, y, p))
    amb = lerp(0.2, 0.42, ease((g - t0) / 6))
    mx, my = journey_common(fr, g, C, A, amb, [(x, y, 170, 0.35 * p) for x, y, p in arrived])
    for (x, y, p) in arrived:
        firefly_glow(fr, x, y, 1.0 * p, 0.9)
    firefly(fr, mx, my, g, "happy", 1.0, glow=1.2)


def scene_home(fr, g, C, A):
    fr[:] = A["home"]
    t0 = C.s(12)
    ground = 668
    p = ease((g - t0 + 0.6) / 3.0)
    px = lerp(-120, 790, p)
    hug = ease((g - t0 - 2.8) / 0.8)
    momx = lerp(930, 885, hug)
    rabbit(fr, "mom", momx, ground, 1.25, flip=True, squash=1 - 0.02 * math.sin(g * 2))
    if p < 1:
        ph = (g * 2.2) % 1
        rabbit(fr, "putu_happy", px, ground, 0.85, hop=55 * math.sin(math.pi * ph))
    else:
        rabbit(fr, "putu_happy", px, ground, 0.85, squash=1 - 0.02 * math.sin(g * 2.4))
    if hug > 0.5:
        for k in range(5):
            q = ((g - t0) * 0.35 + k / 5) % 1
            blit(fr, sp("heart", 0.8 + 0.4 * q), 830 + 40 * math.sin(q * 6 + k), 470 - 220 * q, math.sin(math.pi * q))
    mx, my = 700 + 40 * math.sin(g * 0.8), 340 + 18 * math.sin(g * 2)
    A["sw5"].draw(fr, g, 0.8)
    light(fr, 0.38, [(1000, 455, 260, 0.9), (1100, 600, 240, 0.5), (mx, my, 300, 0.8)] + A["sw5"].lights(g, 0.2))
    add_glow(fr, 1000, 455, 90, (1.0, 0.75, 0.35), 0.5)
    firefly(fr, mx, my, g, "happy", 1.0, glow=1.2)


def scene_ending(fr, g, C, A):
    fr[:] = A["ending"]
    t0 = C.s(14)
    clear = ease((g - t0) / 3.5)
    for i, (sx, ex, y) in enumerate([(470, -500, 160), (780, W + 500, 190), (600, -600, 90), (700, W + 600, 260)]):
        blit(fr, SPR[f"cloud{i}"], lerp(sx, ex, clear), y)
    amb = lerp(0.35, 1.0, clear)
    light(fr, amb, [(640, 230, 400, 0.6)])
    if clear > 0.2:
        add_glow(fr, 640, 230, 260, (0.4, 0.4, 0.3), 0.6 * clear)
        blit(fr, SPR["moonface"], 640, 230, ease((clear - 0.2) / 0.5))
    A["sw6"].draw(fr, g, 1.0)
    bright = 1.0 + 1.2 * ease((g - t0 - 4) / 3)
    firefly(fr, 640, 500 + 15 * math.sin(g * 2), g, "happy", 1.2, glow=bright, big=1.0 + 0.5 * (bright - 1))
    a = ease((g - C.e(14) + 0.2) / 0.7)
    if a > 0:
        draw_text_glow(fr, "end", W / 2, 620, a)


SCENES = [("title", scene_title), ("forest", scene_forest), ("laugh", scene_laugh), ("pond", scene_pond),
          ("storm", scene_storm), ("lost", scene_lost), ("journey", scene_journey), ("join", scene_join),
          ("home", scene_home), ("ending", scene_ending)]


def build_assets():
    build_sprites()
    A = {}
    A["forest"] = bg_forest(seed=1)
    A["forest_wide"], _ = bg_forest(w=W + 240, village=True, seed=2)
    fc, _ = bg_forest(seed=3, moon=(1100, 90))
    A["forest_close"] = np.clip(fc * 0.85, 0, 1)
    A["pond"], A["pond_moon"] = bg_pond()
    A["forest_moon"], _ = bg_forest(seed=4, moon=(640, 130))
    A["forest_dark"], _ = bg_forest(seed=5, moon=(-500, -500))
    A["world"] = world_layers(int(W + 150 * 32 + 200))
    A["home"] = bg_home()
    e = sky(W, H, (0.03, 0.06, 0.18), (0.12, 0.16, 0.36))
    stars(e, 160, 600, 61)
    cv = Cv(W, H, 2)
    bamboo_row(cv, -20, 240, 720, 400, 640, 20, (12, 28, 26, 255), (18, 38, 34, 255), (16, 36, 30, 255), 62, (50, 90))
    bamboo_row(cv, 1040, W + 20, 720, 400, 640, 20, (12, 28, 26, 255), (18, 38, 34, 255), (16, 36, 30, 255), 63, (50, 90))
    hills(cv, W, 640, 12, (10, 26, 20, 255), 64, H)
    blit(e, cv.done(), W / 2, H / 2)
    A["ending"] = np.clip(e, 0, 1)
    A["sw1"] = Swarm(22, 1, (0, 330, W, 620))
    A["sw2"] = Swarm(34, 2, (0, 300, W + 240, 640))
    A["sw3"] = Swarm(14, 3, (0, 80, W, 650), (0.4, 0.7))
    A["sw4"] = Swarm(10, 4, (0, 300, 400, 450), (0.3, 0.5))
    A["sw5"] = Swarm(12, 5, (100, 150, 1000, 450), (0.5, 0.8))
    A["sw6"] = Swarm(40, 6, (0, 300, W, 680))
    r = np.random.default_rng(7)
    A["join"] = []
    for i in range(26):
        side = r.integers(0, 3)
        sx, sy = [(-60, r.uniform(150, 600)), (W + 60, r.uniform(150, 600)), (r.uniform(0, W), -60)][side]
        A["join"].append(dict(sx=sx, sy=sy, tx=r.uniform(80, W - 80), ty=r.uniform(330, 610), delay=i * 0.2 + r.uniform(0, 0.4),
                              w=r.uniform(0.8, 1.8), ph=r.uniform(0, 6.28)))
    return A


def scene_windows(C):
    starts = {}
    for l in C.L:
        starts.setdefault(l["scene"], l["start"])
    ends = {}
    for l in C.L:
        ends[l["scene"]] = l["end"]
    names = [n for n, _ in SCENES]
    bounds = [0.0]
    for a, b in zip(names, names[1:]):
        bounds.append((ends[a] + starts[b]) / 2)
    bounds.append(C.total)
    return bounds


XF = 0.6


def render_frame(g, C, A, bounds):
    fr = np.zeros((H, W, 3), np.float32)
    i = max(k for k in range(len(SCENES)) if bounds[k] <= g + 1e-9) if g >= 0 else 0
    i = min(i, len(SCENES) - 1)
    SCENES[i][1](fr, g, C, A)
    # cross-fade into the next scene
    if i + 1 < len(SCENES) and g > bounds[i + 1] - XF:
        nf = np.zeros_like(fr)
        SCENES[i + 1][1](nf, g, C, A)
        a = ease((g - (bounds[i + 1] - XF)) / XF)
        fr = fr * (1 - a) + nf * a
    fade = min(ease(g / 0.8), ease((C.total - g) / 0.7))
    fr *= fade
    return (np.clip(fr, 0, 1) * 255).astype(np.uint8)


def main():
    build, out = sys.argv[1], sys.argv[2]
    C = Ctx(json.load(open(os.path.join(build, "timeline.json"))))
    A = build_assets()
    bounds = scene_windows(C)
    print("scene bounds", [round(b, 2) for b in bounds], flush=True)
    if out == "--still":
        for ts in sys.argv[3:]:
            Image.fromarray(render_frame(float(ts), C, A, bounds)).save(os.path.join(build, f"still_{ts}.png"))
        return
    n = int(math.ceil(C.total * FPS))
    p = subprocess.Popen(["ffmpeg", "-y", "-loglevel", "error", "-f", "rawvideo", "-pix_fmt", "rgb24", "-s", f"{W}x{H}",
                          "-r", str(FPS), "-i", "-", "-c:v", "libx264", "-preset", "medium", "-crf", "20",
                          "-pix_fmt", "yuv420p", out], stdin=subprocess.PIPE)
    for f in range(n):
        p.stdin.write(render_frame(f / FPS, C, A, bounds).tobytes())
        if f % 240 == 0:
            print(f"frame {f}/{n}", flush=True)
    p.stdin.close()
    p.wait()


if __name__ == "__main__":
    main()
