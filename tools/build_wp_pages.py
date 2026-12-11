"""Build the theme's starter pages (wordpress/aoir-classic/starter/).

Two sources:
  1. The Classic mockup pages (classic/*.html): each window becomes a Group block
     styled "Window", with headings, paragraphs, lists, tables and buttons as real blocks.
  2. Plain pages from the current aoir.org export (Code of Conduct, Bylaws, ...):
     Divi layout code stripped, text kept, as a Classic block to convert later.

Writes starter/<slug>.html (block markup, with {{home}} for the site address) and
starter/pages.json (title, slug, parent, template, order). The theme creates any of
these pages that don't exist yet when it's activated (inc/setup.php).

Usage: python3 tools/build_wp_pages.py
"""
import html as H
import json, os, re
from html.parser import HTMLParser

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, "wordpress", "aoir-classic", "starter")
EXPORT = os.path.join(ROOT, "archived-mockups", "WordPress.2026-11-16.xml")

# Mockup file -> address on the new site (same slugs as the current aoir.org).
LINKS = {
    "index.html": "/", "about.html": "/about/", "news.html": "/news/", "conference.html": "/conference/",
    "publications.html": "/publications/", "membership.html": "/membership/", "awards.html": "/awards/",
    "ethics.html": "/ethics/", "login.html": "/members/", "members.html": "/members/", "airl.html": "/mailing-lists/",
    "spir.html": "/spir/", "shop.html": "/shop/", "committee.html": "/executivecommittee/",
    "aoirchive-committees.html": "/aoirchive/aoirchive_exec/",
    "award-book.html": "/awards/nancy-baym-annual-book-award/", "award-dissertation.html": "/awards/dissertation-award/",
    "award-student-paper.html": "/awards/student-paper/", "award-travel.html": "/awards/travel-scholarship/",
}

# ---------------------------------------------------------------- tiny DOM
VOID = {"br", "img", "input", "hr", "meta", "link", "source"}


class Node:
    def __init__(self, tag, attrs=None, parent=None):
        self.tag, self.attrs, self.children, self.parent = tag, dict(attrs or {}), [], parent

    def cls(self):
        return self.attrs.get("class", "").split()

    def find_all(self, pred):
        for c in self.children:
            if isinstance(c, Node):
                if pred(c):
                    yield c
                yield from c.find_all(pred)

    def first(self, pred):
        return next(self.find_all(pred), None)

    def text(self):
        return "".join(c if isinstance(c, str) else c.text() for c in self.children)


class Builder(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.root = Node("root")
        self.cur = self.root

    def handle_starttag(self, tag, attrs):
        n = Node(tag, attrs, self.cur)
        self.cur.children.append(n)
        if tag not in VOID:
            self.cur = n

    def handle_startendtag(self, tag, attrs):
        self.cur.children.append(Node(tag, attrs, self.cur))

    def handle_endtag(self, tag):
        n = self.cur
        while n is not self.root and n.tag != tag:
            n = n.parent
        if n is not self.root:
            self.cur = n.parent

    def handle_data(self, data):
        self.cur.children.append(data)


def parse(s):
    b = Builder()
    b.feed(s)
    return b.root


# ---------------------------------------------------------------- inline HTML
def link(href):
    # Pages on the current aoir.org become the same page on the new site. Uploaded files
    # (wp-content/) and the old /reports/ PDFs aren't in WordPress, so they keep pointing at aoir.org.
    m = re.match(r"https?://(?:www\.)?aoir\.org/(?!wp-content/|reports/)(.*)$", href)
    if m:
        return "{{home}}" + m.group(1)      # a page on the current aoir.org -> the same page on the new site
    if href.startswith(("http", "mailto:", "#")):
        return href
    page, _, frag = href.partition("#")
    page = page.split("?")[0]
    base = LINKS.get(page, "/" if page else "")
    return "{{home}}" + base.lstrip("/") + ("#" + frag if frag else "") if base else ("#" + frag if frag else "#")


def inline(node):
    """Serialise a node's children as RichText-safe inline HTML."""
    out = []
    for c in node.children:
        if isinstance(c, str):
            out.append(H.escape(c, quote=False))
            continue
        t = c.tag
        if t in ("svg", "button") or "ico" in c.cls() or "sr-only" in c.cls():
            continue
        if t == "br":
            out.append("<br>")
        elif t in ("b", "strong"):
            out.append("<strong>" + inline(c) + "</strong>")
        elif t in ("i", "em"):
            out.append("<em>" + inline(c) + "</em>")
        elif t == "a":
            out.append('<a href="' + H.escape(link(c.attrs.get("href", "#"))) + '">' + inline(c) + "</a>")
        elif t == "code":
            out.append("<code>" + inline(c) + "</code>")
        else:
            out.append(inline(c))
    return re.sub(r"\s+", " ", "".join(out)).strip()


# ---------------------------------------------------------------- blocks
def para(html, size=None, cls=None):
    if not html:
        return ""
    a, classes = {}, []
    if cls:
        a["className"] = cls
        classes.append(cls)
    if size:
        a["fontSize"] = size
        classes.append("has-%s-font-size" % size)
    attrs = (" " + json.dumps(a, ensure_ascii=False)) if a else ""
    c = (' class="%s"' % " ".join(classes)) if classes else ""
    return "<!-- wp:paragraph%s -->\n<p%s>%s</p>\n<!-- /wp:paragraph -->" % (attrs, c, html)


def heading(html, level, size=None):
    a = {}
    if level != 2:
        a["level"] = level
    cls = "wp-block-heading"
    if size:
        a["fontSize"] = size
        cls += " has-%s-font-size" % size
    attrs = (" " + json.dumps(a)) if a else ""
    return "<!-- wp:heading%s -->\n<h%d class=\"%s\">%s</h%d>\n<!-- /wp:heading -->" % (attrs, level, cls, html, level)


def lst(items, ruled=False, size=None, ordered=False):
    items = [i for i in items if i]
    if not items:
        return ""
    a, classes = {}, ["wp-block-list"]
    if ordered:
        a["ordered"] = True
    if ruled:
        a["className"] = "is-style-ruled"
        classes.append("is-style-ruled")
    if size:
        a["fontSize"] = size
        classes.append("has-%s-font-size" % size)
    tag = "ol" if ordered else "ul"
    attrs = (" " + json.dumps(a)) if a else ""
    lis = "\n".join("<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->" % i for i in items)
    return "<!-- wp:list%s -->\n<%s class=\"%s\">%s</%s>\n<!-- /wp:list -->" % (attrs, tag, " ".join(classes), lis, tag)


def buttons(links, right=False):
    if not links:
        return ""
    a = {"layout": {"type": "flex", "justifyContent": "right"}} if right else {}
    attrs = (" " + json.dumps(a)) if a else ""
    out = []
    for text, href, default in links:
        if default:
            out.append('<!-- wp:button {"className":"is-style-default-action"} -->\n<div class="wp-block-button is-style-default-action"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div>\n<!-- /wp:button -->' % (H.escape(href), text))
        else:
            out.append('<!-- wp:button -->\n<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div>\n<!-- /wp:button -->' % (H.escape(href), text))
    return "<!-- wp:buttons%s -->\n<div class=\"wp-block-buttons\">%s</div>\n<!-- /wp:buttons -->" % (attrs, "\n".join(out))


def table(node):
    head = node.first(lambda n: n.tag == "thead")
    body = node.first(lambda n: n.tag == "tbody")
    def rows(sec, cell):
        if not sec:
            return ""
        return "".join("<tr>" + "".join("<%s>%s</%s>" % (cell, inline(td), cell) for td in tr.children if isinstance(td, Node) and td.tag in ("td", "th")) + "</tr>"
                       for tr in sec.children if isinstance(tr, Node) and tr.tag == "tr")
    th = ("<thead>" + rows(head, "th") + "</thead>") if head else ""
    tb = "<tbody>" + rows(body, "td") + "</tbody>"
    return ('<!-- wp:table {"hasFixedLayout":false,"className":"is-style-finder"} -->\n'
            '<figure class="wp-block-table is-style-finder"><table>%s%s</table></figure>\n<!-- /wp:table -->') % (th, tb)


def group(inner, cls, layout="default", extra=None):
    a = {"className": cls, "layout": {"type": layout}}
    if extra:
        a.update(extra)
    return "<!-- wp:group %s -->\n<div class=\"wp-block-group %s\">\n%s\n</div>\n<!-- /wp:group -->" % (json.dumps(a), cls, inner)


def html_block(raw):
    return "<!-- wp:html -->\n%s\n<!-- /wp:html -->" % raw.strip()


def convert(n):
    """One element inside a window body -> block markup."""
    if isinstance(n, str):
        t = n.strip()
        return para(H.escape(t, quote=False)) if t else ""
    c, t = n.cls(), n.tag
    if n.attrs.get("data-shortcode"):   # a mockup preview of something the theme draws live (Wild Apricot, photos)
        return "<!-- wp:shortcode -->\n%s\n<!-- /wp:shortcode -->" % n.attrs["data-shortcode"]
    if t == "svg" or t == "button" or t == "script":
        return ""
    if t in ("h1", "h2", "h3", "h4"):
        level = int(t[1])
        return heading(inline(n), level, "medium" if "sm" in c and level == 2 else None)
    if t == "p":
        if "crumbs" in c:
            return ""
        return para(inline(n), "reading" if "read" in c else ("small" if "small" in c else None))
    if t in ("ul", "ol"):
        def item(li):
            parts = [inline(x) if isinstance(x, Node) else H.escape(x.strip(), quote=False) for x in li.children]
            if "price-list" in c and len([x for x in li.children if isinstance(x, Node)]) == 2:
                label, price = [x for x in li.children if isinstance(x, Node)]
                return inline(label) + ": <strong>" + inline(price) + "</strong>"
            return inline(li)
        items = [item(li) for li in n.children if isinstance(li, Node) and li.tag == "li"]
        return lst(items, ruled="price-list" in c or "ruled" in (n.parent.cls() if n.parent else []), ordered=t == "ol")
    if t == "dl":
        dts = [x for x in n.children if isinstance(x, Node) and x.tag in ("dt", "dd")]
        items, cur = [], None
        for x in dts:
            if x.tag == "dt":
                cur = "<strong>" + inline(x) + "</strong>"
            else:
                items.append((cur + " " if cur else "") + inline(x))
                cur = None
        return lst(items, ruled=True)
    if t == "table":
        return table(n)
    if t == "a":
        if "btn" in c:
            return buttons([(inline(n), link(n.attrs.get("href", "#")), "default" in c)])
        return para('<a href="' + H.escape(link(n.attrs.get("href", "#"))) + '">' + inline(n) + "</a>")
    if t == "div" and "btn-row" in c:
        links = [(inline(a), link(a.attrs.get("href", "#")), "default" in a.cls()) for a in n.children if isinstance(a, Node) and a.tag == "a"]
        return buttons(links, right="flex-end" in n.attrs.get("style", ""))
    if t == "div" and "band" in c:
        ps = [para(inline(s), cls="is-style-chip" if "chip" in s.cls() else "is-style-slab") for s in n.children if isinstance(s, Node)]
        return group("\n".join(ps), "is-style-band", "flex", {"style": {"spacing": {"blockGap": "10px"}}})
    if t == "div" and "inset" in c:
        inner = "\n".join(filter(None, (convert(x) for x in n.children)))
        if "ruled" in c:
            inner = inner.replace('{"className":"is-style-ruled"}', "").replace("wp-block-list is-style-ruled", "wp-block-list")
            ul = n.first(lambda x: x.tag == "ul")
            inner = lst([inline(li) for li in ul.children if isinstance(li, Node) and li.tag == "li"], ruled=True) if ul else inner
        return group(inner, "is-style-inset")
    if t == "div" and "ruled" in c:
        return lst([inline(p) for p in n.children if isinstance(p, Node) and p.tag == "p"], ruled=True, size="small" if "small" in c else None)
    if t == "div" and "infobar" in c:
        spans = [para(inline(s)) for s in n.children if isinstance(s, Node)]
        return group("\n".join(spans), "infobar")
    if t in ("div", "span", "section", "article"):
        return "\n".join(filter(None, (convert(x) for x in n.children)))
    return html_block(H.unescape(str_html(n)))


def str_html(n):
    if isinstance(n, str):
        return H.escape(n, quote=False)
    a = "".join(' %s="%s"' % (k, H.escape(v or "")) for k, v in n.attrs.items())
    if n.tag in VOID:
        return "<%s%s>" % (n.tag, a)
    return "<%s%s>%s</%s>" % (n.tag, a, "".join(str_html(c) for c in n.children), n.tag)


def window(sec):
    c = sec.cls()
    title_el = sec.first(lambda n: "t" in n.cls() and n.parent is not None and "titlebar" in n.parent.cls())
    title = " ".join(title_el.text().split()) if title_el else ""
    span = next((int(x[5:]) for x in c if x.startswith("span-")), 12)
    style = "is-style-note" if "alert" in c else "is-style-window"
    classes = [style] + [x for x in c if x in ("push-down", "push-in", "row-2")]
    parts, flush = [], False
    sb = sec.first(lambda n: "scrapbook" in n.cls())
    if sb is not None:   # community photo slideshow: the theme draws it from approved uploads
        parts.append('<!-- wp:shortcode -->\n[aoir_scrapbook start="%s"]\n<!-- /wp:shortcode -->' % (sb.attrs.get("data-start") or "0"))
        flush = True
    for child in ([] if sb is not None else sec.children):
        if not isinstance(child, Node) or "titlebar" in child.cls():
            continue
        cc = child.cls()
        if "wbody" in cc and "flush" in cc:
            flush = True
        if "wbody" in cc and "ruled" in cc:
            parts.append(lst([inline(p) for p in child.children if isinstance(p, Node) and p.tag == "p"], ruled=True, size="small" if "small" in cc else None))
        elif "wbody" in cc and "small" in cc:
            parts.append(para(inline(child), "small"))
        else:
            parts.append(convert(child))
    if flush:
        classes.append("flush")
    cls = " ".join(classes)
    a = {"metadata": {"name": title}, "tagName": "section", "className": cls,
         "style": {"layout": {"columnSpan": span}}, "layout": {"type": "default"}}
    anchor = sec.attrs.get("id", "")
    if anchor:
        a["anchor"] = anchor          # keeps in-page links like #dues working
    inner = "\n".join(p for p in parts if p)
    idattr = (' id="%s"' % anchor) if anchor else ""
    return "<!-- wp:group %s -->\n<section%s class=\"wp-block-group %s\">\n%s\n</section>\n<!-- /wp:group -->" % (json.dumps(a, ensure_ascii=False), idattr, cls, inner)


def mockup_page(name):
    doc = parse(open(os.path.join(ROOT, "classic", name + ".html"), encoding="utf-8").read())
    main = doc.first(lambda n: n.tag == "main")
    wins = [window(s) for s in main.children if isinstance(s, Node) and s.tag in ("section", "article") and "window" in s.cls()]
    stage = '<!-- wp:group {"className":"aoir-stage","style":{"spacing":{"blockGap":"26px"}},"layout":{"type":"grid","columnCount":12}} -->\n<div class="wp-block-group aoir-stage">\n%s\n</div>\n<!-- /wp:group -->'
    return stage % "\n\n".join(wins)


# ---------------------------------------------------------------- old site export
def export_pages():
    if not os.path.exists(EXPORT):
        return {}
    t = open(EXPORT, encoding="utf-8").read()
    out = {}
    for it in re.findall(r"<item>(.*?)</item>", t, re.S):
        if "<wp:post_type><![CDATA[page]]>" not in it or "<wp:status><![CDATA[publish" not in it:
            continue
        slug = re.search(r"<wp:post_name><!\[CDATA\[(.*?)\]\]>", it).group(1)
        body = re.search(r"<content:encoded><!\[CDATA\[(.*?)\]\]></content:encoded>", it, re.S).group(1)
        out.setdefault(slug, body)
    return out


def clean_divi(body, title):
    s = re.sub(r"\[/?et_pb_[^\]]*\]", "", body)
    s = re.sub(r"<!--.*?-->", "", s, flags=re.S)
    s = re.sub(r'\s(style|class|data-[\w-]+)="[^"]*"', "", s)   # keep id="" so in-page links (bylaws contents) work
    s = re.sub(r"<(?:div|section)\b[^>]*>|</(?:div|section)>", "", s)
    s = re.sub(r'<span\b(?![^>]*\bid=)[^>]*>', "", s)   # spans go, unless they carry an anchor id
    s = re.sub(r"</span>", "", s)
    s = re.sub(r"<h1[^>]*>.*?</h1>", "", s, count=1, flags=re.S)            # the template shows the title
    first = re.match(r"\s*<h[2-3][^>]*>(.*?)</h[2-3]>", s, re.S)
    if first and re.sub(r"\W", "", H.unescape(re.sub("<[^>]+>", "", first.group(1))).lower()) == re.sub(r"\W", "", title.lower()):
        s = s[first.end():]
    s = re.sub(r"\[(?:at)\]", "@", s).replace(" [dot] ", ".")
    s = re.sub(r"https?://(www\.)?aoir\.org/(?!wp-content/|reports/)", "{{home}}", s)   # page links; images and PDFs stay on the old site for now
    s = re.sub(r"\n{3,}", "\n\n", s).strip()
    return s


# ---------------------------------------------------------------- pages
MOCKUP = [  # title, slug, parent slug, mockup file
    ("About", "about", "", "about"),
    ("Membership", "membership", "", "membership"),
    ("Conference", "conference", "", "conference"),
    ("Publications", "publications", "", "publications"),
    ("Awards", "awards", "", "awards"),
    ("Nancy Baym Annual Book Award", "nancy-baym-annual-book-award", "awards", "award-book"),
    ("Annual Dissertation Award", "dissertation-award", "awards", "award-dissertation"),
    ("Best Student Paper", "student-paper", "awards", "award-student-paper"),
    ("Travel Scholarship", "travel-scholarship", "awards", "award-travel"),
    ("Ethics", "ethics", "", "ethics"),
]
FROM_EXPORT = [  # title, slug, parent slug
    ("Community", "community", ""),
    ("Past Conferences", "past-conferences", ""),
    ("Submission and Review Information for AoIR Conferences", "sub_review_info_aoir", ""),
    ("AoIR's Risky Research Guide", "riskyresearchguide", ""),
    ("AoIR Code of Conduct", "codeofconduct", ""),
    ("Bylaws", "bylaws", ""),
    ("AoIR Privacy Policy", "aoir-privacy-policy", ""),
    ("Diversity and Inclusivity", "diversity-and-inclusivity", ""),
    ("Mailing List Rules and Etiquette", "mailing-list-rules-and-etiquette", "mailing-lists"),
    ("Political Statement Policy and Process", "political-statement-policy-and-process", "about"),
]
PATTERN_PAGES = [  # title, slug, parent slug, template, pattern slug
    ("Members", "members", "", "members-area", "members-dashboard"),
    ("Mailing List", "mailing-lists", "", "page-wide", "airl-hub"),
    ("Shop", "shop", "", "page-wide", "shop"),
    ("Executive Committee", "executivecommittee", "", "page-wide", "executive-committee"),
    ("Photo Archive", "photos", "", "page-wide", "photo-archive"),
    ("Events", "events", "", "page-wide", "events"),
    ("Donate", "donate", "", "page-wide", "donate"),
]


def contact_page():
    """One Contact window (the page uses the full-width template, so no window-in-a-window)."""
    import sys
    sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
    from committee_current import STAFF
    staff = "\n".join(para('<strong>%s</strong>, %s<br><a href="mailto:%s">%s</a>' % (n, t, e, e)) for n, t, e in STAFF)
    inner = "\n".join([
        heading("Contact", 1),
        para("Questions, comments or concerns? We want to hear from you. Write to the person below who fits best, and we'll route your message to the right place.", "reading"),
        heading("Professional staff", 2, "medium"),
        staff,
        para("Questions about the programme or reviewing go to the current conference committee.", "small"),
    ])
    a = {"metadata": {"name": "Contact"}, "tagName": "section", "className": "is-style-window",
         "style": {"layout": {"columnSpan": 8}}, "layout": {"type": "default"}}
    win = "<!-- wp:group %s -->\n<section class=\"wp-block-group is-style-window\">\n%s\n</section>\n<!-- /wp:group -->" % (json.dumps(a), inner)
    return ('<!-- wp:group {"className":"aoir-stage","style":{"spacing":{"blockGap":"26px"}},"layout":{"type":"grid","columnCount":12}} -->\n'
            '<div class="wp-block-group aoir-stage">\n%s\n</div>\n<!-- /wp:group -->') % win


def main():
    os.makedirs(OUT, exist_ok=True)
    manifest, order = [], 0
    for title, slug, parent, src in MOCKUP:
        page = mockup_page(src)
        if src == "conference":
            from build_conference_photos import theme_starter  # pictures and postcards as real blocks
            page = theme_starter(page)
        open(os.path.join(OUT, slug + ".html"), "w").write(page)
        order += 1
        manifest.append({"title": title, "slug": slug, "parent": parent, "template": "page-wide", "file": slug + ".html", "order": order})
    exp = export_pages()
    for title, slug, parent in FROM_EXPORT:
        if slug not in exp:
            print("not in export:", slug)
            continue
        open(os.path.join(OUT, slug + ".html"), "w").write(clean_divi(exp[slug], title))
        order += 1
        manifest.append({"title": title, "slug": slug, "parent": parent, "template": "", "file": slug + ".html", "order": order})
    open(os.path.join(OUT, "contact.html"), "w").write(contact_page())
    manifest.append({"title": "Contact", "slug": "contact", "parent": "", "template": "page-wide", "file": "contact.html", "order": order + 1})
    for title, slug, parent, template, pattern in PATTERN_PAGES:
        order += 1
        manifest.append({"title": title, "slug": slug, "parent": parent, "template": template, "pattern": pattern, "order": order})
    # parents before children
    manifest.sort(key=lambda m: (1 if m["parent"] else 0, m["order"]))
    json.dump(manifest, open(os.path.join(OUT, "pages.json"), "w"), indent=1, ensure_ascii=False)
    print(len(manifest), "starter pages written to", os.path.relpath(OUT, ROOT))


if __name__ == "__main__":
    main()
