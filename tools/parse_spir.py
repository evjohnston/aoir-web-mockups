"""Turn the raw OAI-PMH pages from harvest_spir.py into clean JSON.

Writes:
  data/spir.json            every paper, full detail (for the WordPress importer)
  classic/data/spir-index.js      compact list for the mockup's search page
  classic/data/spir-abstracts.js  id -> abstract, loaded on demand
  (.js rather than .json so the mockup also works when opened straight from disk)
"""
import glob, html, json, os, re, collections
import xml.etree.ElementTree as ET

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
NS = {"oai": "http://www.openarchives.org/OAI/2.0/", "dc": "http://purl.org/dc/elements/1.1/"}

# Where each annual meeting was held, for the "conference" facet.
PLACES = {
    2000: "Lawrence", 2001: "Minneapolis", 2002: "Maastricht", 2003: "Toronto", 2004: "Brighton",
    2005: "Chicago", 2006: "Brisbane", 2007: "Vancouver", 2008: "Copenhagen", 2009: "Milwaukee",
    2010: "Gothenburg", 2011: "Seattle", 2012: "Salford", 2013: "Denver", 2014: "Daegu",
    2015: "Phoenix", 2016: "Berlin", 2017: "Tartu", 2018: "Montréal", 2019: "Brisbane",
    2020: "Online", 2021: "Online", 2022: "Dublin", 2023: "Philadelphia", 2024: "Sheffield",
    2025: "Niterói", 2026: "Mexico City",
}


def name_order(creator):
    """'Stanfill, Mel' -> 'Mel Stanfill'."""
    c = " ".join(creator.split())
    if "," in c:
        last, first = [p.strip() for p in c.split(",", 1)]
        return (first + " " + last).strip()
    return c


# Spellings to keep when a title was entered in capitals.
KEEP = {w.upper(): w for w in """AI AIs AoIR API APIs AR VR XR NFT NFTs ICT ICTs IoT LLM LLMs GPT ChatGPT GenAI US USA UK EU UN NGO NGOs
LGBTQ LGBTQ+ LGBTQIA+ 2SLGBTQIA+ COVID COVID-19 HIV BIPOC DIY DIY-IT MMO MMOs MMORPG RPG ASMR VTuber VTubers
TikTok YouTube YouTuber YouTubers WeChat WhatsApp QAnon 4chan 8chan Reddit Twitter Instagram Facebook OnlyFans
WikiLeaks Wikipedia Twitch Discord Telegram Mastodon Bluesky iPhone iPad eSports esports Web3 SMS URL DNS ID IDs
II III IV""".split()}


def tidy_title(t):
    t = " ".join(html.unescape(t).split())
    letters = [ch for ch in t if ch.isalpha()]
    # Many titles were entered in capitals; convert those to title case, keeping acronyms.
    if letters and sum(ch.isupper() for ch in letters) / len(letters) > 0.8:
        small = {"a", "an", "and", "as", "at", "but", "by", "for", "in", "of", "on", "or", "the", "to", "via", "vs", "with", "from", "into"}
        out, start = [], True
        for w in t.split(" "):
            core = w.strip("\"'“”‘’()[]:;,.?!")
            lead = w[: len(w) - len(w.lstrip("\"'“”‘’([")) ]
            tail = w[len(lead) + len(core):]
            if core.upper() in KEEP:
                word = KEEP[core.upper()]
            elif not start and core.lower() in small:
                word = core.lower()
            else:
                word = "-".join(KEEP.get(p.upper(), p[:1].upper() + p[1:].lower()) for p in core.split("-"))
            out.append(lead + word + tail)
            start = bool(tail) and tail[-1] in ":?!."
        t = " ".join(out)
    return t


def year_of(source, date):
    m = re.search(r";\s*(\d{4})\s*:", source)
    if m:
        return int(m.group(1))
    m = re.search(r"\bIR\s?(\d{1,2})\b", source)
    if m:
        return 1999 + int(m.group(1))       # IR1 = 2000 ... IR16 = 2015
    m = re.search(r"\b(20\d\d)\b", source)
    if m:
        return int(m.group(1))
    return int(date[:4]) if date else None


papers = []
for f in sorted(glob.glob(os.path.join(ROOT, "data", "spir-raw", "page-*.xml"))):
    root = ET.parse(f).getroot()
    for rec in root.iterfind(".//oai:record", NS):
        head = rec.find("oai:header", NS)
        if head.get("status") == "deleted":
            continue
        md = rec.find(".//{http://www.openarchives.org/OAI/2.0/oai_dc/}dc")
        if md is None:
            continue
        get = lambda tag: [(e.text or "").strip() for e in md.findall("dc:" + tag, NS) if (e.text or "").strip()]
        ident = head.findtext("oai:identifier", "", NS)
        aid = int(re.search(r"(\d+)$", ident).group(1))
        sets = [s.text for s in head.findall("oai:setSpec", NS)]
        sources = get("source")
        issue = next((s for s in sources if "Selected Papers" in s), "")
        date = (get("date") or [""])[0]
        year = year_of(issue, date)
        subjects = []
        for s in get("subject"):
            for part in re.split(r"[;,]", s):
                part = " ".join(part.split()).strip(" .").lower()
                if part and len(part) < 60 and part not in subjects:
                    subjects.append(part)
        urls = get("identifier")
        page = next((u for u in urls if "/article/view/" in u), f"https://spir.aoir.org/ojs/index.php/spir/article/view/{aid}")
        doi = next((u for u in urls if "doi.org" in u or u.startswith("10.")), "")
        papers.append({
            "id": aid,
            "title": tidy_title((get("title") or ["(untitled)"])[0]),
            "authors": [name_order(c) for c in get("creator")],
            "year": year,
            "place": PLACES.get(year, ""),
            "type": "Panel" if "spir:Pan" in sets else "Paper",
            "keywords": subjects,
            "abstract": html.unescape(" ".join((get("description") or [""])[0].split())),
            "issue": issue.split(";")[-1].strip() if issue else "",
            "published": date,
            "ojs_url": page,
            "pdf_url": next(iter(get("relation")), ""),
            "doi": doi,
        })

papers.sort(key=lambda p: (-(p["year"] or 0), p["title"].lower()))
os.makedirs(os.path.join(ROOT, "classic", "data"), exist_ok=True)
json.dump(papers, open(os.path.join(ROOT, "data", "spir.json"), "w"), ensure_ascii=False, indent=1)

# Compact index for the browser: short keys, authors and keywords as indexes into lookup tables.
authors = sorted({a for p in papers for a in p["authors"]}, key=lambda a: a.split()[-1].lower() if a else "")
kw_count = collections.Counter(k for p in papers for k in p["keywords"])
keywords = [k for k, n in kw_count.most_common() if n >= 2]
ai = {a: i for i, a in enumerate(authors)}
ki = {k: i for i, k in enumerate(keywords)}
index = {
    "authors": authors,
    "keywords": keywords,
    "places": PLACES,
    "papers": [[p["id"], p["title"], [ai[a] for a in p["authors"]], p["year"], 1 if p["type"] == "Panel" else 0,
                [ki[k] for k in p["keywords"] if k in ki], p["pdf_url"].rsplit("/article/view/", 1)[-1] if p["pdf_url"] else ""]
               for p in papers],
}
def write_js(name, var, obj):
    with open(os.path.join(ROOT, "classic", "data", name), "w") as fh:
        fh.write("window." + var + " = " + json.dumps(obj, ensure_ascii=False, separators=(",", ":")) + ";\n")
index["dois"] = {p["id"]: p["doi"].replace("https://doi.org/", "") for p in papers if p["doi"]}
write_js("spir-index.js", "SPIR", index)
write_js("spir-abstracts.js", "SPIR_ABSTRACTS", {p["id"]: p["abstract"] for p in papers})

yrs = collections.Counter(p["year"] for p in papers)
print(len(papers), "papers;", len(authors), "authors;", len(keywords), "keywords (2+ uses)")
print("by type:", collections.Counter(p["type"] for p in papers))
print("by year:", sorted(yrs.items(), key=lambda x: x[0] or 0))
print("with DOI:", sum(1 for p in papers if p["doi"]), " with PDF:", sum(1 for p in papers if p["pdf_url"]))
print("issues:", collections.Counter(p["issue"] for p in papers).most_common(6))
