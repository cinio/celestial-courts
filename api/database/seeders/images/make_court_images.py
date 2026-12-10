"""
Draw placeholder photos for the Cebu test venues: an illustrated view of
each venue's hall, a top-down overview of its courts, and one top-down
photo per sport for its courts. Writes JPEGs into the given directory.

    pip install pillow
    python make_court_images.py api/database/seeders/images

They are illustrations, not photos of the real venues. CebuTestDataSeeder
attaches them to the venues and their courts.
"""
import math
import random
import sys
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter

W, H = 1200, 750
SS = 2  # supersampling for smooth edges

# Court sizes in metres (both sports use a 13.4 x 6.1 m court).
LEN, WID = 13.41, 6.10

VENUES = [
    # slug, sports (sport -> count), setting, floor (court), surround, wall
    ("metrosports-center", {"badminton": 4}, "indoor", (34, 120, 88), (176, 92, 62), (214, 210, 200)),
    ("centcom-badminton-court", {"badminton": 3}, "indoor", (30, 104, 128), (60, 66, 80), (196, 204, 214)),
    ("city-sports-club-cebu", {"badminton": 4}, "indoor", (40, 132, 76), (150, 108, 70), (226, 220, 206)),
    ("homecourt-cebu", {"badminton": 2, "pickleball": 2}, "indoor", (38, 110, 150), (70, 140, 90), (220, 214, 204)),
    ("the-courts-of-cebu", {"pickleball": 8}, "indoor", (36, 92, 160), (52, 128, 92), (232, 232, 236)),
    ("88th-pickleclub", {"pickleball": 2}, "outdoor", (42, 104, 170), (64, 140, 84), None),
    ("the-paddle-house", {"pickleball": 4}, "covered", (176, 70, 54), (52, 96, 140), (206, 200, 190)),
    ("superior-pickleball-court", {"pickleball": 3}, "outdoor", (40, 120, 160), (180, 96, 60), None),
    ("pickle-pop-cebu", {"pickleball": 2}, "covered", (110, 70, 160), (60, 150, 130), (230, 224, 214)),
]

WHITE = (246, 246, 242)


def shade(color, factor):
    return tuple(max(0, min(255, int(c * factor))) for c in color)


def mix(a, b, t):
    return tuple(int(a[i] + (b[i] - a[i]) * t) for i in range(3))


def court_lines(sport):
    """Line segments in court metres: (x1, y1, x2, y2), x across, y along."""
    w, l = WID, LEN
    mid = l / 2
    lines = [
        (0, 0, w, 0), (0, l, w, l), (0, 0, 0, l), (w, 0, w, l),
    ]
    if sport == "badminton":
        side = 0.46
        short = 1.98
        long_doubles = 0.76
        lines += [
            (side, 0, side, l), (w - side, 0, w - side, l),
            (0, mid - short, w, mid - short), (0, mid + short, w, mid + short),
            (0, long_doubles, w, long_doubles), (0, l - long_doubles, w, l - long_doubles),
            (w / 2, 0, w / 2, mid - short), (w / 2, mid + short, w / 2, l),
        ]
    else:  # pickleball
        kitchen = 2.13
        lines += [
            (0, mid - kitchen, w, mid - kitchen), (0, mid + kitchen, w, mid + kitchen),
            (w / 2, 0, w / 2, mid - kitchen), (w / 2, mid + kitchen, w / 2, l),
        ]
    return lines


def court_fill(sport, floor):
    """Coloured zones inside the court: list of (x1, y1, x2, y2, color)."""
    if sport == "pickleball":
        mid = LEN / 2
        return [
            (0, 0, WID, LEN, floor),
            (0, mid - 2.13, WID, mid + 2.13, shade(floor, 0.86)),  # the kitchen
        ]
    return [(0, 0, WID, LEN, floor)]


def noise(img, amount=6, seed=0):
    rnd = random.Random(seed)
    grain = Image.effect_noise(img.size, amount * 4).convert("RGB")
    out = Image.blend(img, grain, 0.04)
    return out


# ---------------------------------------------------------------- top-down

def top_down(sports_seq, floor, surround, seed, single=False):
    """Courts side by side seen from above (rotated so length runs across)."""
    img = Image.new("RGB", (W * SS, H * SS), surround)
    d = ImageDraw.Draw(img)
    n = len(sports_seq)
    gap = 2.2
    margin = 2.0
    cols = 2 if n >= 3 else 1
    rows = math.ceil(n / cols)
    # Length runs left-right; courts in a grid.
    total_w = cols * LEN + (cols - 1) * gap * 1.5 + 2 * margin
    total_h = rows * WID + (rows - 1) * gap + 2 * margin
    scale = min(W * SS / total_w, H * SS / total_h)
    grid_w = (cols * LEN + (cols - 1) * gap * 1.5) * scale
    grid_h = (rows * WID + (rows - 1) * gap) * scale
    ox0 = (W * SS - grid_w) / 2
    oy0 = (H * SS - grid_h) / 2

    def origin(i):
        return (ox0 + (i % cols) * (LEN + gap * 1.5) * scale, oy0 + (i // cols) * (WID + gap) * scale)

    # Soft light pools.
    light = Image.new("L", img.size, 0)
    ld = ImageDraw.Draw(light)
    for i in range(n):
        ox, top = origin(i)
        cy = top + WID / 2 * scale
        for cx in (ox + LEN * scale * 0.25, ox + LEN * scale * 0.75):
            r = WID * scale * 0.9
            ld.ellipse((cx - r * 1.4, cy - r, cx + r * 1.4, cy + r), fill=60)
    light = light.filter(ImageFilter.GaussianBlur(80 * SS))
    img = Image.composite(Image.new("RGB", img.size, (255, 255, 255)), img, light.point(lambda v: v // 3))
    d = ImageDraw.Draw(img)

    lw = max(2, int(0.05 * scale))
    for i, sport in enumerate(sports_seq):
        ox, top = origin(i)

        def pt(x, y, ox=ox, top=top):
            # x across the court -> screen y, y along -> screen x
            return (ox + y * scale, top + x * scale)

        for x1, y1, x2, y2, color in court_fill(sport, floor):
            a, b = pt(x1, y1), pt(x2, y2)
            d.rectangle((min(a[0], b[0]), min(a[1], b[1]), max(a[0], b[0]), max(a[1], b[1])), fill=color)
        for x1, y1, x2, y2 in court_lines(sport):
            d.line((pt(x1, y1), pt(x2, y2)), fill=WHITE, width=lw)
        # Net with its shadow.
        a, b = pt(-0.3, LEN / 2), pt(WID + 0.3, LEN / 2)
        d.line(((a[0] + 2 * SS, a[1]), (b[0] + 2 * SS, b[1])), fill=shade(floor, 0.6), width=lw * 2)
        d.line((a, b), fill=(30, 30, 34), width=lw * 2)
        d.line((a, b), fill=(235, 235, 235), width=max(1, lw // 2))
        for p in (a, b):
            d.ellipse((p[0] - lw * 1.6, p[1] - lw * 1.6, p[0] + lw * 1.6, p[1] + lw * 1.6), fill=(40, 40, 44))

    img = img.resize((W, H), Image.LANCZOS)
    return noise(img, seed=seed)


# ------------------------------------------------------------- perspective

def hall(sports_seq, floor, surround, wall, setting, seed):
    """A view from behind the baseline of the first courts."""
    rnd = random.Random(seed)
    img = Image.new("RGB", (W * SS, H * SS))
    d = ImageDraw.Draw(img)
    horizon = int(H * SS * 0.36)

    # Sky or ceiling.
    if setting == "outdoor":
        top, bottom = (92, 150, 214), (196, 222, 240)
    elif setting == "covered":
        top, bottom = (70, 70, 76), (150, 170, 190)
    else:
        top, bottom = (38, 40, 48), (88, 90, 100)
    for yy in range(horizon):
        d.line((0, yy, W * SS, yy), fill=mix(top, bottom, yy / horizon))

    if setting == "outdoor":
        # Distant trees and a fence line.
        for i in range(40):
            cx = rnd.uniform(0, W * SS)
            r = rnd.uniform(40, 90) * SS
            d.ellipse((cx - r, horizon - r * 1.2, cx + r, horizon + r * 0.3), fill=mix((40, 96, 58), (70, 120, 70), rnd.random()))
        for x in range(0, W * SS, 24 * SS):
            d.line((x, horizon - 60 * SS, x, horizon), fill=(70, 80, 80), width=2 * SS)
        d.line((0, horizon - 60 * SS, W * SS, horizon - 60 * SS), fill=(70, 80, 80), width=3 * SS)
    else:
        # Back wall.
        wall_top = int(horizon * 0.42)
        for yy in range(wall_top, horizon):
            d.line((0, yy, W * SS, yy), fill=shade(wall, 0.78 + 0.22 * (yy - wall_top) / (horizon - wall_top)))
        if setting == "covered":
            # Open sides: a band of daylight under the roof.
            d.rectangle((0, wall_top, W * SS, wall_top + 40 * SS), fill=(210, 226, 238))
        # Roof trusses and lights.
        for i in range(-6, 7):
            x = W * SS / 2 + i * 190 * SS
            d.line((x, 0, W * SS / 2 + i * 60 * SS, wall_top), fill=shade(top, 0.7), width=6 * SS)
        for row, (yy, size) in enumerate(((wall_top * 0.25, 46), (wall_top * 0.55, 30), (wall_top * 0.8, 18))):
            for i in range(-3, 4):
                x = W * SS / 2 + i * (360 - row * 110) * SS
                s = size * SS
                d.rounded_rectangle((x - s * 1.6, yy - s * 0.3, x + s * 1.6, yy + s * 0.3), radius=s * 0.3, fill=(255, 252, 236))

    # Floor.
    for yy in range(horizon, H * SS):
        t = (yy - horizon) / (H * SS - horizon)
        d.line((0, yy, W * SS, yy), fill=shade(surround, 0.75 + 0.3 * t))

    # Camera: behind the first court's baseline, raised.
    # Near baseline at the bottom edge, far baseline a little below the
    # horizon: sy = horizon + cam_h * focal / z.
    z0 = 2.6
    focal = 300 * SS
    cam_h = (H * SS - horizon) * z0 / focal
    cx_world = WID / 2 + 1.2
    n = len(sports_seq)
    gap = 2.2

    def project(x, y):
        z = y + z0
        return (W * SS / 2 + (x - cx_world) * focal / z, horizon + cam_h * focal / z)

    lw_near = 0.06
    for i in range(min(n, 4)):
        sport = sports_seq[i]
        offset = i * (WID + gap) - (0 if n == 1 else (WID + gap) * 0)
        for x1, y1, x2, y2, color in court_fill(sport, floor):
            poly = [project(offset + x1, y1), project(offset + x2, y1), project(offset + x2, y2), project(offset + x1, y2)]
            d.polygon(poly, fill=color)
        for x1, y1, x2, y2 in court_lines(sport):
            # Draw as thin quads so lines thin with distance.
            steps = 12
            for s in range(steps):
                ya = y1 + (y2 - y1) * s / steps
                yb = y1 + (y2 - y1) * (s + 1) / steps
                xa = x1 + (x2 - x1) * s / steps
                xb = x1 + (x2 - x1) * (s + 1) / steps
                pa, pb = project(offset + xa, ya), project(offset + xb, yb)
                width = max(1, int(lw_near * focal / (min(ya, yb) + z0)))
                d.line((pa, pb), fill=WHITE, width=width)
        # Net.
        net_h = 1.55 if sport == "badminton" else 0.91
        top_off = 0.0 if sport == "pickleball" else 0.0
        a0, b0 = project(offset - 0.3, LEN / 2), project(offset + WID + 0.3, LEN / 2)
        scale = focal / (LEN / 2 + z0)
        a1 = (a0[0], a0[1] - net_h * scale)
        b1 = (b0[0], b0[1] - net_h * scale)
        band = 0.76 * scale if sport == "badminton" else net_h * scale
        mesh = Image.new("RGBA", img.size, (0, 0, 0, 0))
        md = ImageDraw.Draw(mesh)
        md.polygon([a1, b1, (b1[0], b1[1] + band), (a1[0], a1[1] + band)], fill=(20, 20, 24, 150))
        img.paste(mesh, (0, 0), mesh)
        d = ImageDraw.Draw(img)
        d.line((a1, b1), fill=WHITE, width=max(2, int(0.05 * scale)))
        for p0, p1 in ((a0, a1), (b0, b1)):
            d.line((p0, p1), fill=(40, 40, 46), width=max(3, int(0.06 * scale)))

    img = img.filter(ImageFilter.GaussianBlur(0.6 * SS))
    img = img.resize((W, H), Image.LANCZOS)
    # Vignette.
    vig = Image.new("L", (W, H), 0)
    ImageDraw.Draw(vig).ellipse((-W * 0.2, -H * 0.25, W * 1.2, H * 1.25), fill=255)
    vig = vig.filter(ImageFilter.GaussianBlur(120))
    img = Image.composite(img, shade_img(img, 0.6), vig)
    return noise(img, seed=seed)


def shade_img(img, factor):
    return img.point(lambda v: int(v * factor))


def main(out_dir):
    out = Path(out_dir)
    out.mkdir(parents=True, exist_ok=True)
    for index, (slug, sports, setting, floor, surround, wall) in enumerate(VENUES):
        seq = [sport for sport, count in sports.items() for _ in range(count)]
        hall(seq, floor, surround, wall or (200, 200, 200), setting, index).save(out / f"{slug}-hall.jpg", quality=80, optimize=True, progressive=True)
        top_down(seq[:4], floor, surround, index + 100).save(out / f"{slug}-courts.jpg", quality=80, optimize=True, progressive=True)
        for sport in sports:
            top_down([sport], floor, surround, index + 200).save(out / f"{slug}-{sport}-court.jpg", quality=80, optimize=True, progressive=True)
    print("wrote", len(list(out.glob("*.jpg"))), "images to", out)


if __name__ == "__main__":
    main(sys.argv[1])
