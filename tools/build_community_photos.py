"""Stand-in community photos for the Scrapbook slideshows and the Photo Archive.

AoIR has no freely licensed photos of its own community online, so these are
conference scenes from Wikimedia Commons, credited on the Photo Archive page.
They are replaced by members' own photos once people contribute them (on the
WordPress site the theme dithers each approved upload the same way, in inc/photos.php).

Input:  _photos/community/<slug>.jpg  (not committed; downloaded from Commons if missing)
Output: assets/community/ and the theme's assets/images/community/:
        <slug>.png (Scrapbook size), tile-<slug>.png (archive grid), color/ copies for hover,
        and standins.json (read by the theme while no member photos are approved).
        Also fills the <!-- scrapbook --> and <!-- photo-archive --> markers in classic/*.html.
Run from the repo root:  python3 tools/build_community_photos.py
"""
import html, json, os, re, sys, urllib.parse, urllib.request

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from build_conference_photos import ROOT, TILE, dither, colour  # noqa: E402

SRC = os.path.join(ROOT, "_photos", "community")
OUTS = [os.path.join(ROOT, "assets", "community"),
        os.path.join(ROOT, "wordpress", "aoir-classic", "assets", "images", "community")]
SCRAP = (332, 222)   # the full width of a 4-column window

# slug: (caption, Commons file, author, licence, licence URL, year shown in the archive)
PHOTOS = {
    "poster-session": ("Poster session", "GD09 Poster Session.jpg", "David Eppstein", "CC BY-SA 3.0", "https://creativecommons.org/licenses/by-sa/3.0", 2024),
    "hallway": ("Catching up between panels", "2013 - NEXT13 - Coffee- Networking-Break - 8764 (8682576413).jpg", "NEXT Conference", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", 2024),
    "registration": ("Registration desk, day one", "Registration desk, State of the Map 2024 Day 1.jpg", "SotM 2024", "CC BY-SA 2.0", "https://creativecommons.org/licenses/by-sa/2.0", 2025),
    "coffee": ("The coffee break", "2013 - NEXT13 - Coffee- Networking-Break - 8749 (8683692900).jpg", "NEXT Conference", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", 2025),
    "panel": ("A plenary panel", "José Antonio Ocampo, Pranab Bardhan & Anthony J. Venables.jpg", "UNU-WIDER", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", 2023),
    "workshop": ("Pre-conference workshop", "EWE WIKIMEDIANS 05.jpg", "Amuzujoe", "CC BY-SA 4.0", "https://creativecommons.org/licenses/by-sa/4.0", 2026),
    "table-talk": ("Lunch-table conversation", "2013 - NEXT13 - Coffee- Networking-Break - 9029 (8683678972).jpg", "NEXT Conference", "CC BY 2.0", "https://creativecommons.org/licenses/by/2.0", 2026),
    "dinner": ("Conference dinner", "2013 NOAA Satellite Conference (14379192167).jpg", "NOAASatellites", "Public domain", "", 2023),
}


def fetch(slug):
    path = os.path.join(SRC, slug + ".jpg")
    if not os.path.exists(path):
        os.makedirs(SRC, exist_ok=True)
        url = "https://commons.wikimedia.org/wiki/Special:FilePath/" + urllib.parse.quote(PHOTOS[slug][1]) + "?width=900"
        req = urllib.request.Request(url, headers={"User-Agent": "aoir-mockup-build/1.0"})
        with open(path, "wb") as f:
            f.write(urllib.request.urlopen(req, timeout=60).read())
    return path


def credit(slug):
    cap, f, artist, lic, lic_url, year = PHOTOS[slug]
    page = "https://commons.wikimedia.org/wiki/File:" + urllib.parse.quote(f.replace(" ", "_"))
    licence = f'<a href="{lic_url}">{lic}</a>' if lic_url else lic
    return f'{html.escape(cap)}: <a href="{page}">{html.escape(artist)}</a>, {licence}'


def scrapbook(start=0, uid="sb1", link="photos.html", img="../assets/community/"):
    """A Scrapbook window: one photo at a time, moving on every 6 seconds (site.js / windows.js)."""
    slugs = list(PHOTOS)
    slides = "\n".join(
        f'          <li><a href="{link}"><img src="{img}{s}.png" alt="" width="{SCRAP[0]}" height="{SCRAP[1]}" loading="lazy">'
        f'<span class="sb-cap">{html.escape(PHOTOS[s][0])}<span class="sr-only"> (open the Photo Archive)</span></span></a></li>'
        for s in slugs)
    return (f'<!-- scrapbook -->\n    <section class="window span-4" aria-labelledby="{uid}">\n'
            f'      <div class="titlebar"><span class="box" aria-hidden="true"></span><h2 class="t" id="{uid}">Scrapbook</h2><button class="shade" type="button" aria-expanded="true" aria-label="Collapse Scrapbook"></button></div>\n'
            f'      <div class="wbody flush scrapbook" data-start="{start}" data-interval="6000">\n'
            f'        <div class="sb-bar"><span class="sb-count">1 of {len(slugs)}</span><span>AoIR community · stand-in photos</span></div>\n'
            f'        <ul class="sb-slides">\n{slides}\n        </ul>\n'
            '        <div class="sb-controls"><button type="button" class="sb-prev"><span class="sr-only">Previous photo</span></button><button type="button" class="sb-pause" aria-pressed="false">Pause</button><button type="button" class="sb-next"><span class="sr-only">Next photo</span></button>'
            f'<a class="sb-add" href="{link}#add">Add Yours…</a></div>\n'
            '      </div>\n    </section>\n    <!-- /scrapbook -->')


def archive():
    """The Photo Archive's grid, newest year first."""
    years = sorted({v[5] for v in PHOTOS.values()}, reverse=True)
    out = []
    for y in years:
        items = "\n".join(
            f'          <li><a href="../assets/community/color/{s}.jpg"><img src="../assets/community/tile-{s}.png" alt="" width="{TILE[0]}" height="{TILE[1]}" loading="lazy">'
            f'<span class="pc-name">{html.escape(PHOTOS[s][0])}</span></a><span class="pc-meta">Photo: {html.escape(PHOTOS[s][2])}</span></li>'
            for s in PHOTOS if PHOTOS[s][5] == y)
        out.append(f'        <h3 class="photo-year">{y}</h3>\n        <ul class="postcards photo-grid">\n{items}\n        </ul>')
    creds = "; ".join(credit(s) for s in PHOTOS)
    return ("<!-- photo-archive -->\n" + "\n".join(out) +
            f'\n        <details class="credits"><summary>Photo credits</summary><p class="small">These are stand-ins from Wikimedia Commons until members add their own; they keep their licences. {creds}.</p></details>\n'
            "        <!-- /photo-archive -->")


def fill_pages():
    for name in ("index", "conference", "photos"):
        path = os.path.join(ROOT, "classic", name + ".html")
        if not os.path.exists(path):
            continue
        s = open(path, encoding="utf-8").read()
        start = {"index": 0, "conference": 3, "photos": 5}[name]
        s = re.sub(r"<!-- scrapbook -->.*?<!-- /scrapbook -->", lambda m: scrapbook(start), s, flags=re.S)
        s = re.sub(r"<!-- photo-archive -->.*?<!-- /photo-archive -->", lambda m: archive(), s, flags=re.S)
        open(path, "w", encoding="utf-8").write(s)


def main():
    for out in OUTS:
        os.makedirs(os.path.join(out, "color"), exist_ok=True)
    for slug in PHOTOS:
        src = fetch(slug)
        for name, size in ((slug, SCRAP), ("tile-" + slug, TILE)):
            bw, col = dither(src, size), colour(src, size)
            for out in OUTS:
                bw.save(os.path.join(out, name + ".png"), optimize=True)
                col.save(os.path.join(out, "color", name + ".jpg"), quality=74, optimize=True, progressive=True)
        print("photo", slug)
    standins = [{"slug": s, "caption": v[0], "author": v[2], "licence": v[3], "licence_url": v[4], "year": v[5],
                 "source": "https://commons.wikimedia.org/wiki/File:" + urllib.parse.quote(v[1].replace(" ", "_"))}
                for s, v in PHOTOS.items()]
    json.dump(standins, open(os.path.join(OUTS[1], "standins.json"), "w", encoding="utf-8"), indent=1, ensure_ascii=False)
    fill_pages()


if __name__ == "__main__":
    main()
