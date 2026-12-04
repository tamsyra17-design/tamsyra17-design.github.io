# -*- coding: utf-8 -*-
"""Bengali narration with Meta MMS-TTS (facebook/mms-tts-ben) + SRT + timing JSON."""
import json, sys, os
import numpy as np, torch, scipy.io.wavfile as wav
from transformers import VitsModel, AutoTokenizer
sys.path.insert(0, os.path.dirname(__file__))
from story import LINES, SUB_OVERRIDES

OUT = sys.argv[1]
os.makedirs(OUT, exist_ok=True)
torch.manual_seed(7)
model = VitsModel.from_pretrained("facebook/mms-tts-ben")
tok = AutoTokenizer.from_pretrained("facebook/mms-tts-ben")
model.speaking_rate = 0.92
model.noise_scale = 0.55
SR = model.config.sampling_rate

LEAD = 1.0          # silence before the first line
GAP = 0.55          # pause between lines in one scene
SCENE_GAP = 1.1     # pause when the scene changes
TAIL = 2.5

def tts(text):
    with torch.no_grad():
        w = model(**tok(text, return_tensors="pt")).waveform[0].numpy()
    # trim near-silent edges
    idx = np.where(np.abs(w) > 0.01)[0]
    return w[max(0, idx[0]-400): idx[-1]+800] if len(idx) else w

def ts(t):
    ms = int(round(t*1000)); h, ms = divmod(ms, 3600000); m, ms = divmod(ms, 60000); s, ms = divmod(ms, 1000)
    return f"{h:02}:{m:02}:{s:02},{ms:03}"

chunks, t, timeline = [np.zeros(int(LEAD*SR))], LEAD, []
for i, (scene, text) in enumerate(LINES):
    if i > 0:
        g = SCENE_GAP if LINES[i-1][0] != scene else GAP
        chunks.append(np.zeros(int(g*SR))); t += g
    w = tts(text)
    w = w / (np.abs(w).max() + 1e-9) * 0.9
    dur = len(w)/SR
    timeline.append({"i": i, "scene": scene, "start": t, "end": t+dur,
                     "text": SUB_OVERRIDES.get(i, text)})
    chunks.append(w); t += dur
    print(f"{i:2} {scene:8} {dur:5.2f}s  {text}")
chunks.append(np.zeros(int(TAIL*SR))); t += TAIL
audio = np.concatenate(chunks).astype(np.float32)
wav.write(os.path.join(OUT, "narration.wav"), SR, audio)

# SRT: split long lines into two subtitle cues at a sentence/comma boundary
srt, n = [], 1
for e in timeline:
    txt = e["text"]
    parts = [txt]
    if len(txt) > 60:
        for sep in ["। ", "! ", "? ", ", "]:
            k = txt.find(sep, len(txt)//3)
            if k != -1:
                parts = [txt[:k+1].strip(), txt[k+1:].strip()]; break
    total = sum(len(p) for p in parts); s = e["start"]
    for p in parts:
        d = (e["end"]-e["start"]) * len(p)/total
        srt.append(f"{n}\n{ts(s)} --> {ts(s+d)}\n{p}\n"); n += 1; s += d
open(os.path.join(OUT, "story.srt"), "w", encoding="utf-8").write("\n".join(srt))
json.dump({"duration": t, "lines": timeline}, open(os.path.join(OUT, "timeline.json"), "w"), ensure_ascii=False, indent=1)
print("total", round(t, 2), "s")
