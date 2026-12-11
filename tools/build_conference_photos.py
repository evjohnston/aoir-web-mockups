"""1-bit pictures of the conference cities, and the Past Conferences window built from them.

Photos come from Wikimedia Commons (free licences, credited on the page) and are
Atkinson-dithered to pure black and white so they sit in the 1-bit windows.

Input:  _photos/conferences/<slug>.jpg  (not committed; downloaded from Commons if missing)
Output: assets/conferences/<slug>.png and the theme's assets/images/conferences/<slug>.png,
        the Past Conferences window in classic/conference.html and in the theme's starter/conference.html.
Run from the repo root:  python3 tools/build_conference_photos.py
"""
import html, os, re, sys, urllib.parse, urllib.request
import numpy as np
from PIL import Image, ImageDraw, ImageFilter, ImageOps

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC = os.path.join(ROOT, "_photos", "conferences")
OUTS = [os.path.join(ROOT, "assets", "conferences"),
        os.path.join(ROOT, "wordpress", "aoir-classic", "assets", "images", "conferences")]
TILE = (204, 136)   # shown at exactly this size in CSS pixels, so every dot is one pixel
HERO = (700, 250)   # the full width of an 8-column window
TONE = 0.6          # average brightness each picture is brought to before dithering

# slug: (Commons file, author, licence, licence URL, landmark, crop x, crop y)  crop = 0..1 focus
PHOTOS = {
    "rimini": ("Rimini - Ponte di Tiberio - GT - 2025-09-09 21-43-15 001.jpg", "Terragio67", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "the Ponte di Tiberio", .5, .5),
    "mexico-city": ("Palacio de Bellas Artes 00 (2).JPG", "لا روسا", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "the Palacio de Bellas Artes", .5, .4),
    "niteroi": ("Vista Geral do Museu de Arte Contemporânea de Niterói... MAC.jpg", "Maria Fátima Leite", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "the Niterói Contemporary Art Museum", .5, .5),
    "sheffield": ("Sheffield Town Hall (27475677653).jpg", "Tim Green", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", "Sheffield Town Hall", .5, .4),
    "philadelphia": ("City Hall, Philadelphia PA.jpg", "John Phelan", "CC BY-SA 3.0", "https://creativecommons.org/licenses/by-sa/3.0", "City Hall", .5, .45),
    "dublin": ("Ha'penny Bridge, Dublin - 2022-07-20.jpg", "The wub", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "the Ha'penny Bridge", .5, .6),
    "brisbane": ("Story Bridge Panorama.jpg", "Cyron Ray Macey", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", "the Story Bridge", .35, .5),
    "brisbane-2006": ("Brisbane Riverfire 2009 Bridge.jpg", "pauls parking", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", "Riverfire over the Story Bridge", .5, .5),
    "montreal": ("Montreal skyline 2011.jpg", "abdallahh", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", "the skyline", .5, .5),
    "tartu": ("Tartu Town Hall 2015.jpg", "Cayambe", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "the Town Hall", .5, .35),
    "berlin": ("Brandenburger Tor morgens.jpg", "Thomas Wolf, www.foto-tw.de", "CC BY-SA 3.0", "https://creativecommons.org/licenses/by-sa/3.0", "the Brandenburg Gate", .5, .3),
    "phoenix": ("Phoenix skyline Arizona USA.jpg", "unknown author", "Public domain", "", "the skyline", .5, .5),
    "daegu": ("Colorful DAEGU Sculpture, Duryu Park, Daegu.jpg", "Choi2451", "CC BY-SA 3.0", "https://creativecommons.org/licenses/by-sa/3.0", "Duryu Park and 83 Tower", .5, .55),
    "denver": ("Skyline and Sunflowers (15429055175).jpg", "USFWS Mountain-Prairie", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", "the skyline and the Front Range", .5, .4),
    "salford": ("MediaCityUK, July 2016 (01).JPG", "Ardfern", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "MediaCityUK", .5, .4),
    "seattle": ("Space Needle and Seattle skyline from Kerry Park with waxing gibbous moon, 27 June 2026.jpg", "Guywelch2000", "CC BY 4.0", "https://creativecommons.org/licenses/by/4.0", "the Space Needle", .5, .5),
    "gothenburg": ("Poseidon statue in Götaplatsen, Gothenburg 2.jpg", "Crannofonix", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "Poseidon in Götaplatsen", .5, .4),
    "milwaukee": ("Milwaukee Art Museum 1 (Mulad).jpg", "Michael Hicks", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", "the Milwaukee Art Museum", .5, .5),
    "copenhagen": ("Nyhavn, Copenhagen, 20220618 1725 7350.jpg", "Jakub Hałun", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "Nyhavn", .5, .5),
    "vancouver": ("Vancouver Skyline and Mountains.jpg", "Kyle Pearce", "CC BY-SA 2.0", "https://creativecommons.org/licenses/by-sa/2.0", "the skyline and the North Shore mountains", .5, .5),
    "chicago": ("Skyline de Chicago desde el centro, Illinois, Estados Unidos, 2012-10-20, DD 06.jpg", "Diego Delso", "CC BY-SA 3.0", "https://creativecommons.org/licenses/by-sa/3.0", "the skyline", .5, .5),
    "brighton": ("Palace Pier April 2018 01.jpg", "Arild Vågen", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "the Palace Pier", .5, .5),
    "toronto": ("Sunset Toronto Skyline Panorama Crop from Snake Island.jpg", "Jchmrt", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "the CN Tower and skyline", .5, .5),
    "maastricht": ("Maastricht, de Servaasbrug RM28026 en de Sint-Martinuskerk RM27823 IMG 0965 2022-04-03 12.44.jpg", "Michielverbeek", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "the Sint Servaasbrug", .5, .5),
    "minneapolis": ("Stone Arch Bridge as viewed from downriver 2019-08-08.jpg", "August Schwerdfeger", "CC BY 4.0", "https://creativecommons.org/licenses/by/4.0", "the Stone Arch Bridge", .5, .5),
    "lawrence": ("Fraser Hall at Kansas by Ian Ballinger.jpg", "Ian Ballinger", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", "Fraser Hall, University of Kansas", .5, .5),
}

# (name, link path on aoir.org or None, city, year, photo slug or "online")
CONFERENCES = [
    ("#AoIR2026: Regenerations", "aoir2026/", "Mexico City", 2026, "mexico-city"),
    ("#AoIR2025: Ruptures", "aoir2025/", "Niterói", 2025, "niteroi"),
    ("#AoIR2024: Industry", "aoir2024/", "Sheffield", 2024, "sheffield"),
    ("#AoIR2023: Revolutions", "aoir2023/", "Philadelphia", 2023, "philadelphia"),
    ("#AoIR2022: Decolonising the internet", "aoir2022/", "Dublin", 2022, "dublin"),
    ("#AoIR2021: Independence", "aoir2021confinfo/", "online", 2021, "online"),
    ("#AoIR2020: Life", "aoir2020/", "online", 2020, "online"),
    ("#AoIR2019: Trust in the System", "aoir2019/", "Brisbane", 2019, "brisbane"),
    ("#AoIR2018: Transnational Materialities", "aoir2018/", "Montréal", 2018, "montreal"),
    ("#AoIR2017: Networked Publics", "aoir2017/", "Tartu", 2017, "tartu"),
    ("#AoIR2016: Internet Rules!", "aoir2016/", "Berlin", 2016, "berlin"),
    ("IR 16: Digital Imaginaries", "ir16/", "Phoenix", 2015, "phoenix"),
    ("IR 15: Boundaries and Intersections", None, "Daegu", 2014, "daegu"),
    ("IR 14: Resistance + Appropriation", None, "Denver", 2013, "denver"),
    ("IR 13: Technologies", None, "Salford", 2012, "salford"),
    ("IR 12: Performance and Participation", None, "Seattle", 2011, "seattle"),
    ("IR 11: Sustainability, Participation, Action", None, "Gothenburg", 2010, "gothenburg"),
    ("IR 10: Internet: Critical", None, "Milwaukee", 2009, "milwaukee"),
    ("IR 9: Rethinking Communities, Rethinking Place", None, "Copenhagen", 2008, "copenhagen"),
    ("IR 8: Let’s Play!", None, "Vancouver", 2007, "vancouver"),
    ("IR 7: Internet Convergences", None, "Brisbane", 2006, "brisbane-2006"),
    ("IR 6: Internet Generations", None, "Chicago", 2005, "chicago"),
    ("IR 5: Ubiquity?", None, "Brighton", 2004, "brighton"),
    ("IR 4: Broadening the Band", None, "Toronto", 2003, "toronto"),
    ("IR 3: Net/Work/Theory", None, "Maastricht", 2002, "maastricht"),
    ("IR 2: InterConnections", None, "Minneapolis", 2001, "minneapolis"),
    ("IR 1: The State of the Interdiscipline", None, "Lawrence", 2000, "lawrence"),
]


def fetch(slug):
    path = os.path.join(SRC, slug + ".jpg")
    if not os.path.exists(path):
        os.makedirs(SRC, exist_ok=True)
        url = "https://commons.wikimedia.org/wiki/Special:FilePath/" + urllib.parse.quote(PHOTOS[slug][0]) + "?width=900"
        req = urllib.request.Request(url, headers={"User-Agent": "aoir-mockup-build/1.0"})
        with open(path, "wb") as f:
            f.write(urllib.request.urlopen(req, timeout=60).read())
    return path


def atkinson(a):
    """Bill Atkinson's dither, as on the original Macintosh: 3/4 of the error spread to six neighbours."""
    a = a.astype(np.float32).copy()
    h, w = a.shape
    out = np.zeros((h, w), dtype=np.uint8)
    for y in range(h):
        for x in range(w):
            old = a[y, x]
            new = 255.0 if old >= 128 else 0.0
            out[y, x] = 255 if new else 0
            e = (old - new) / 8.0
            if x + 1 < w: a[y, x + 1] += e
            if x + 2 < w: a[y, x + 2] += e
            if y + 1 < h:
                if x > 0: a[y + 1, x - 1] += e
                a[y + 1, x] += e
                if x + 1 < w: a[y + 1, x + 1] += e
            if y + 2 < h: a[y + 2, x] += e
    return out


def dither(src, size, fx=.5, fy=.5):
    W, H = size
    im = Image.open(src).convert("L")
    w, h = im.size
    cw, ch = (int(h * W / H), h) if w / h > W / H else (w, int(w * H / W))
    x0, y0 = int((w - cw) * fx), int((h - ch) * fy)
    im = im.crop((x0, y0, x0 + cw, y0 + ch)).resize((W, H), Image.LANCZOS)
    im = ImageOps.autocontrast(im, cutoff=1).filter(ImageFilter.UnsharpMask(radius=1.2, percent=90, threshold=2))
    a = np.asarray(im, dtype=np.float32) / 255.0
    # even out the brightness so dark night shots and pale skies read alike once dithered
    mean = float(np.clip(a.mean(), .05, .95))
    a = a ** (np.log(TONE) / np.log(mean))
    return Image.fromarray(atkinson(a * 255)).convert("1")


def colour(src, size, fx=.5, fy=.5):
    """The same crop in full colour at twice the size, shown on hover."""
    W, H = size[0] * 2, size[1] * 2
    im = Image.open(src).convert("RGB")
    w, h = im.size
    cw, ch = (int(h * W / H), h) if w / h > W / H else (w, int(w * H / W))
    x0, y0 = int((w - cw) * fx), int((h - ch) * fy)
    return im.crop((x0, y0, x0 + cw, y0 + ch)).resize((W, H), Image.LANCZOS)


def save_colour(im, name):
    for out in OUTS:
        os.makedirs(os.path.join(out, "color"), exist_ok=True)
        im.save(os.path.join(out, "color", name + ".jpg"), quality=74, optimize=True, progressive=True)


def online_tile():
    """No city for the online years: a dithered grey desktop with a small window on it."""
    W, H = TILE
    im = Image.new("1", (W, H), 1)
    d = ImageDraw.Draw(im)
    for y in range(H):
        for x in range((y % 2), W, 2):
            if y % 2 == 0 or x % 4 == 1:
                d.point((x, y), 0)
    bx, by, bw, bh = 52, 30, 100, 72
    d.rectangle((bx + 3, by + 3, bx + bw + 3, by + bh + 3), fill=0)
    d.rectangle((bx, by, bx + bw, by + bh), fill=1, outline=0, width=2)
    d.rectangle((bx, by, bx + bw, by + 14), fill=1, outline=0, width=2)
    for yy in range(by + 4, by + 12, 2):
        d.line((bx + 4, yy, bx + bw - 4, yy), fill=0)
    d.rectangle((bx + 42, by + 3, bx + 58, by + 12), fill=1)
    cx, cy = bx + bw // 2, by + 44
    for r in (8, 16, 24):
        d.arc((cx - r, cy - r, cx + r, cy + r), 225, 315, fill=0, width=3)
    d.ellipse((cx - 3, cy - 3, cx + 3, cy + 3), fill=0)
    return im


def save(im, name):
    for out in OUTS:
        os.makedirs(out, exist_ok=True)
        im.save(os.path.join(out, name + ".png"), optimize=True)


def credit_line(slug):
    f, artist, lic, lic_url, landmark, *_ = PHOTOS[slug]
    page = "https://commons.wikimedia.org/wiki/File:" + urllib.parse.quote(f.replace(" ", "_"))
    city = next((c[2] for c in CONFERENCES if c[4] == slug), "Rimini")
    licence = f'<a href="{lic_url}">{lic}</a>' if lic_url else lic
    return f'{html.escape(city)}, {html.escape(landmark)}: <a href="{page}">{html.escape(artist)}</a>, {licence}'


def credits_text():
    lines = [credit_line("rimini")] + [credit_line(c[4]) for c in CONFERENCES if c[4] != "online"]
    return ("Pictures dithered to black and white from photos on Wikimedia Commons, which keep their licences. "
            + "; ".join(lines) + ".")


def mockup_window():
    cards = []
    for name, link, city, year, photo in CONFERENCES:
        title = f'<a href="https://aoir.org/{link}">{html.escape(name)}</a>' if link else html.escape(name)
        cards.append(f'          <li><img src="../assets/conferences/{photo}.png" alt="" width="{TILE[0]}" height="{TILE[1]}" loading="lazy">'
                     f'<span class="pc-name">{title}</span><span class="pc-meta">{html.escape(city)} · {year}</span></li>')
    return ("<!-- postcards -->\n"
            '      <div class="wbody">\n        <ul class="postcards">\n' + "\n".join(cards) + "\n        </ul>\n"
            f'        <details class="credits"><summary>Photo credits</summary><p class="small">{credits_text()}</p></details>\n'
            "      </div>\n      <!-- /postcards -->")


def theme_window():
    cards = []
    for name, link, city, year, photo in CONFERENCES:
        title = f'<a href="{{{{home}}}}{link}">{html.escape(name)}</a>' if link else html.escape(name)
        cards.append(
            '<!-- wp:group {"className":"aoir-postcard","layout":{"type":"default"}} -->\n<div class="wp-block-group aoir-postcard">\n'
            f'<!-- wp:image {{"width":"{TILE[0]}px","height":"{TILE[1]}px","sizeSlug":"full"}} -->\n'
            f'<figure class="wp-block-image size-full is-resized"><img src="{{{{theme}}}}assets/images/conferences/{photo}.png" alt="" style="width:{TILE[0]}px;height:{TILE[1]}px"/></figure>\n'
            '<!-- /wp:image -->\n'
            f'<!-- wp:paragraph {{"className":"pc-name"}} -->\n<p class="pc-name">{title}</p>\n<!-- /wp:paragraph -->\n'
            f'<!-- wp:paragraph {{"className":"pc-meta"}} -->\n<p class="pc-meta">{html.escape(city)} · {year}</p>\n<!-- /wp:paragraph -->\n'
            '</div>\n<!-- /wp:group -->')
    return ('<!-- wp:group {"metadata": {"name": "Past Conferences"}, "tagName": "section", "className": "is-style-window", "style": {"layout": {"columnSpan": 12}}, "layout": {"type": "default"}, "anchor": "past"} -->\n'
            '<section id="past" class="wp-block-group is-style-window">\n'
            '<!-- wp:group {"className": "infobar", "layout": {"type": "default"}} -->\n<div class="wp-block-group infobar">\n'
            f'<!-- wp:paragraph -->\n<p>{len(CONFERENCES)} items</p>\n<!-- /wp:paragraph -->\n'
            '<!-- wp:paragraph -->\n<p>1 on the way</p>\n<!-- /wp:paragraph -->\n</div>\n<!-- /wp:group -->\n'
            '<!-- wp:group {"className":"aoir-postcards","layout":{"type":"default"}} -->\n<div class="wp-block-group aoir-postcards">\n'
            + "\n".join(cards) +
            '\n</div>\n<!-- /wp:group -->\n'
            '<!-- wp:details {"className":"aoir-credits"} -->\n<details class="wp-block-details aoir-credits"><summary>Photo credits</summary>'
            f'<!-- wp:paragraph {{"fontSize":"small"}} -->\n<p class="has-small-font-size">{credits_text()}</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n'
            '</section>\n<!-- /wp:group -->\n')


HERO_ALT = "The Ponte di Tiberio, a Roman bridge over the Marecchia in Rimini"
HERO_CAPTION = 'Ponte di Tiberio, Rimini. Photo: Terragio67, <a href="https://creativecommons.org/licenses/by-sa/4.0">CC BY-SA 4.0</a>'


def theme_hero():
    return ('<!-- wp:image {"sizeSlug":"full","className":"is-style-window-header"} -->\n'
            f'<figure class="wp-block-image size-full is-style-window-header"><img src="{{{{theme}}}}assets/images/conferences/rimini-wide.png" alt="{HERO_ALT}"/>'
            f'<figcaption class="wp-element-caption">{HERO_CAPTION}</figcaption></figure>\n<!-- /wp:image -->\n')


def theme_starter(s):
    """Starter conference.html with the header picture and the postcard window as real blocks.
    Also called by build_wp_pages.py, whose generic converter can't turn these into blocks."""
    s = re.sub(r'<!-- wp:html -->\n<figure class="hero".*?<!-- /wp:html -->\n', lambda m: theme_hero(), s, flags=re.S)
    if "is-style-window-header" not in s:
        first = s.index('<section class="wp-block-group is-style-window">\n') + len('<section class="wp-block-group is-style-window">\n')
        s = s[:first] + theme_hero() + s[first:]
    start = s.index('<!-- wp:group {"metadata": {"name": "Past Conferences"}')
    end = s.rindex("</div>\n<!-- /wp:group -->")   # end of the stage group
    return s[:start] + theme_window() + s[end:]


def main():
    for slug, (*_, fx, fy) in PHOTOS.items():
        src = fetch(slug)
        save(dither(src, TILE, fx, fy), slug)
        save_colour(colour(src, TILE, fx, fy), slug)
        print("tile", slug)
    save(dither(fetch("rimini"), HERO, .5, .55), "rimini-wide")
    save_colour(colour(fetch("rimini"), HERO, .5, .55), "rimini-wide")
    save(online_tile(), "online")

    page = os.path.join(ROOT, "classic", "conference.html")
    s = open(page, encoding="utf-8").read()
    s, n = re.subn(r"<!-- postcards -->.*?<!-- /postcards -->", lambda m: mockup_window(), s, flags=re.S)
    if not n:
        sys.exit("classic/conference.html: no <!-- postcards --> markers")
    open(page, "w", encoding="utf-8").write(s)

    starter = os.path.join(ROOT, "wordpress", "aoir-classic", "starter", "conference.html")
    s = open(starter, encoding="utf-8").read()
    open(starter, "w", encoding="utf-8").write(theme_starter(s))
    print("wrote", page, "and", starter)


if __name__ == "__main__":
    main()
