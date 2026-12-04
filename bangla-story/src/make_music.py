# -*- coding: utf-8 -*-
"""Gentle lullaby background: warm pad chords + music-box notes + faint crickets."""
import sys, numpy as np, scipy.io.wavfile as wav
dur = float(sys.argv[2]); SR = 44100
n = int(dur * SR); t = np.arange(n) / SR
out = np.zeros(n, np.float32)
hz = lambda m: 440 * 2 ** ((m - 69) / 12)
chords = [[48, 55, 60, 64], [45, 52, 57, 60], [41, 48, 53, 57], [43, 50, 55, 59]]   # C Am F G
melody = [[72, 76, 79, 76], [69, 72, 76, 72], [65, 69, 72, 77], [67, 71, 74, 79]]
CH = 4.0
for k in range(int(dur / CH) + 1):
    t0 = k * CH; c = chords[k % 4]
    i0, i1 = int(t0 * SR), min(n, int((t0 + CH + 1.5) * SR))
    if i0 >= n: break
    tt = np.arange(i1 - i0) / SR
    env = np.minimum(tt / 1.2, 1) * np.clip((CH + 1.5 - tt) / 1.5, 0, 1)
    for m in c:
        for det in (-0.6, 0.6):
            out[i0:i1] += 0.035 * env * np.sin(2 * np.pi * (hz(m) + det) * tt)
    for j, m in enumerate(melody[k % 4]):          # music box, one note per beat
        s0 = int((t0 + j * 1.0 + 0.05) * SR); s1 = min(n, s0 + int(2.5 * SR))
        if s0 >= n: break
        tt2 = np.arange(s1 - s0) / SR
        e2 = np.exp(-tt2 * 2.2) * np.minimum(tt2 / 0.005, 1)
        out[s0:s1] += 0.05 * e2 * (np.sin(2 * np.pi * hz(m) * tt2) + 0.3 * np.sin(4 * np.pi * hz(m) * tt2))
# simple echo for space
d = int(0.33 * SR)
for _ in range(3):
    out[d:] += 0.35 * out[:-d]
# crickets
r = np.random.default_rng(3)
for _ in range(int(dur * 0.8)):
    s0 = int(r.uniform(0, dur - 1) * SR); L = int(0.25 * SR)
    tt = np.arange(L) / SR; f = r.uniform(4200, 4800)
    out[s0:s0 + L] += 0.006 * np.sin(2 * np.pi * f * tt) * (np.sin(2 * np.pi * 28 * tt) > 0.3) * np.hanning(L)
out *= np.minimum(t / 2.0, 1) * np.clip((dur - t) / 2.5, 0, 1)
out /= np.abs(out).max() + 1e-9
wav.write(sys.argv[1], SR, (out * 0.8).astype(np.float32))
