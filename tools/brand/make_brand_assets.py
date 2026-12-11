"""Derive Arzware POS brand assets from the master logo.

Usage: python3 -I make_brand_assets.py <master.png> <out_dir>

The master is a flat logo on a near-white ground. Each pixel is modelled as a
blend of the ground and one of the solid brand colours, so edges keep their
anti-aliasing while every shape stays fully opaque in its true colour.
"""
import sys
import json
import numpy as np
from PIL import Image

src, out = sys.argv[1], sys.argv[2]
img = np.asarray(Image.open(src).convert("RGB")).astype(np.float64)
h, w, _ = img.shape

# Ground colour from the four corners.
corners = np.concatenate([img[:20, :20], img[:20, -20:], img[-20:, :20], img[-20:, -20:]]).reshape(-1, 3)
bg = np.median(corners, axis=0)
dist = np.sqrt(((img - bg) ** 2).sum(axis=2))

# Solid brand colours: cluster strongly-coloured pixels.
solid = img[dist > 150]
seeds = np.array([[4, 42, 68], [242, 106, 108], [250, 148, 52], [132, 102, 172]], dtype=np.float64)
for _ in range(12):
    lab = np.argmin(((solid[:, None, :] - seeds[None]) ** 2).sum(axis=2), axis=1)
    seeds = np.array([np.median(solid[lab == k], axis=0) for k in range(len(seeds))])
palette = np.round(seeds).astype(int)

# Per pixel: project onto each ground->colour line, keep the best fit.
diff = img - bg
best_a = np.zeros((h, w))
best_k = np.zeros((h, w), dtype=int)
best_err = np.full((h, w), np.inf)
for k, c in enumerate(palette.astype(np.float64)):
    v = c - bg
    a = np.clip((diff @ v) / (v @ v), 0.0, 1.0)
    err = ((diff - a[..., None] * v) ** 2).sum(axis=2)
    better = err < best_err
    best_err[better], best_a[better], best_k[better] = err[better], a[better], k
best_a[dist < 6] = 0.0  # clean ground noise

rgba = np.zeros((h, w, 4), dtype=np.uint8)
rgba[..., :3] = palette[best_k]
rgba[..., 3] = np.round(best_a * 255).astype(np.uint8)
logo = Image.fromarray(rgba, "RGBA")

# Split mark and wordmark at the empty band between them.
rows = (rgba[..., 3] > 8).any(axis=1)
ys = np.where(rows)[0]
gap_start = gap_end = None
run_start = None
for y in range(ys.min(), ys.max() + 1):
    if not rows[y]:
        if run_start is None:
            run_start = y
    else:
        if run_start is not None and y - run_start > 10:
            gap_start, gap_end = run_start, y
            break
        run_start = None
if gap_start is None:
    raise SystemExit("could not find the band between mark and wordmark")


def trim(im, pad=0):
    bbox = im.getchannel("A").point(lambda v: 255 if v > 8 else 0).getbbox()
    im = im.crop(bbox)
    if pad:
        canvas = Image.new("RGBA", (im.width + 2 * pad, im.height + 2 * pad), (0, 0, 0, 0))
        canvas.paste(im, (pad, pad))
        im = canvas
    return im


full = trim(logo)
mark = trim(logo.crop((0, 0, w, gap_start)))
word = trim(logo.crop((0, gap_end, w, h)))


def fit(im, max_w=None, max_h=None):
    s = 1.0
    if max_w:
        s = min(s, max_w / im.width)
    if max_h:
        s = min(s, max_h / im.height)
    if s < 1.0:
        im = im.resize((round(im.width * s), round(im.height * s)), Image.LANCZOS)
    return im


def recolor(im, rgb):
    arr = np.asarray(im).copy()
    arr[..., :3] = rgb
    return Image.fromarray(arr, "RGBA")


def square(im, size, pad_ratio, bg_rgba):
    canvas = Image.new("RGBA", (size, size), bg_rgba)
    inner = round(size * (1 - 2 * pad_ratio))
    m = im.copy()
    m.thumbnail((inner, inner), Image.LANCZOS)
    canvas.alpha_composite(m, ((size - m.width) // 2, (size - m.height) // 2))
    return canvas


fit(full, max_w=1024).save(f"{out}/arzware-logo.png", optimize=True)
fit(mark, max_h=512).save(f"{out}/arzware-mark.png", optimize=True)
fit(word, max_w=1000).save(f"{out}/arzware-wordmark.png", optimize=True)
fit(recolor(word, (255, 255, 255)), max_w=1000).save(f"{out}/arzware-wordmark-white.png", optimize=True)

def reverse_navy(im):
    """On dark grounds the navy shape disappears: swap it for white."""
    arr = np.asarray(im).copy()
    navy = np.all(arr[..., :3] == palette[0], axis=2)
    arr[navy, :3] = 255
    return Image.fromarray(arr, "RGBA")


mark_dark = reverse_navy(mark)
fit(mark_dark, max_h=512).save(f"{out}/arzware-mark-on-dark.png", optimize=True)
fit(reverse_navy(full), max_w=1024).save(f"{out}/arzware-logo-on-dark.png", optimize=True)

# Horizontal lockup (mark + wordmark), as used in the arzware.net header.
m = fit(mark, max_h=176)
wd = fit(word, max_h=round(176 * 18 / 44))
gap = round(176 * 0.18)
lock = Image.new("RGBA", (m.width + gap + wd.width, m.height), (0, 0, 0, 0))
lock.alpha_composite(m, (0, 0))
lock.alpha_composite(wd, (m.width + gap, (m.height - wd.height) // 2))
lock.save(f"{out}/arzware-lockup-horizontal.png", optimize=True)
lock_w = Image.new("RGBA", lock.size, (0, 0, 0, 0))
lock_w.alpha_composite(fit(mark_dark, max_h=176), (0, 0))
lock_w.alpha_composite(recolor(wd, (255, 255, 255)), (m.width + gap, (m.height - wd.height) // 2))
lock_w.save(f"{out}/arzware-lockup-horizontal-white.png", optimize=True)

# Icons.
clear = (0, 0, 0, 0)
white = (255, 255, 255, 255)
square(mark, 32, 0.04, clear).save(f"{out}/favicon-32x32.png", optimize=True)
square(mark, 16, 0.02, clear).save(f"{out}/favicon-16x16.png", optimize=True)
square(mark, 180, 0.14, white).convert("RGB").save(f"{out}/apple-touch-icon.png", optimize=True)
square(mark, 192, 0.12, clear).save(f"{out}/icon-192.png", optimize=True)
square(mark, 512, 0.12, clear).save(f"{out}/icon-512.png", optimize=True)
square(mark, 256, 0.04, clear).save(f"{out}/favicon.ico", sizes=[(16, 16), (32, 32), (48, 48), (64, 64)])

hexes = {name: "#%02X%02X%02X" % tuple(c) for name, c in zip(["navy", "coral", "orange", "purple"], palette)}
print(json.dumps({"background": [int(v) for v in bg], "logo_palette": hexes,
                  "split_rows": [int(gap_start), int(gap_end)],
                  "full": full.size, "mark": mark.size, "word": word.size}))
