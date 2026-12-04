# -*- coding: utf-8 -*-
"""Burn Bengali subtitles with correct shaping (Pillow + libraqm), since libass here lacks complex shaping."""
import os, re, subprocess, sys
from PIL import Image, ImageDraw, ImageFont
video, audio, srt, out, tmp = sys.argv[1:6]
FONT = ImageFont.truetype("/usr/share/fonts/truetype/noto/NotoSansBengali-Bold.ttf", 34)
W, MAXW = 1280, 1100
os.makedirs(tmp, exist_ok=True)

def secs(s):
    h, m, rest = s.split(":"); sec, ms = rest.split(",")
    return int(h) * 3600 + int(m) * 60 + int(sec) + int(ms) / 1000

cues = []
for block in open(srt, encoding="utf-8").read().strip().split("\n\n"):
    ls = block.strip().split("\n")
    a, b = [secs(x.strip()) for x in ls[1].split("-->")]
    cues.append((a, b, " ".join(ls[2:])))

d = ImageDraw.Draw(Image.new("RGBA", (10, 10)))
files = []
for i, (a, b, text) in enumerate(cues):
    words, lines, cur = text.split(), [], ""
    for w in words:
        t = (cur + " " + w).strip()
        if d.textlength(t, font=FONT) > MAXW and cur:
            lines.append(cur); cur = w
        else:
            cur = t
    lines.append(cur)
    lh = 52
    h = lh * len(lines) + 24
    img = Image.new("RGBA", (W, h), (0, 0, 0, 0))
    dr = ImageDraw.Draw(img)
    bw = max(dr.textlength(l, font=FONT) for l in lines) + 48
    dr.rounded_rectangle([(W - bw) / 2, 0, (W + bw) / 2, h], 16, fill=(0, 0, 0, 150))
    for k, l in enumerate(lines):
        tw = dr.textlength(l, font=FONT)
        dr.text(((W - tw) / 2, 8 + k * lh), l, font=FONT, fill=(255, 255, 255, 255), stroke_width=2, stroke_fill=(20, 10, 0, 255))
    f = os.path.join(tmp, f"sub_{i:02}.png"); img.save(f); files.append((f, a, b, h))

args = ["ffmpeg", "-y", "-loglevel", "error", "-i", video, "-i", audio]
for f, *_ in files:
    args += ["-i", f]
chain, last = [], "[0:v]"
for k, (f, a, b, h) in enumerate(files):
    lab = f"[v{k}]"
    chain.append(f"{last}[{k + 2}:v]overlay=0:H-{h}-26:enable='between(t,{a:.3f},{b:.3f})'{lab}")
    last = lab
args += ["-filter_complex", ";".join(chain), "-map", last, "-map", "1:a", "-c:v", "libx264", "-preset", "medium", "-crf", "21",
         "-pix_fmt", "yuv420p", "-c:a", "aac", "-b:a", "192k", "-shortest", "-movflags", "+faststart", out]
subprocess.run(args, check=True)
print("ok", len(files), "cues")
