"""Check every link in the mockup, the theme and the SPIR plugin.

  python3 tools/check_links.py            # external links + mockup files
  python3 tools/check_links.py --old      # also list links that still point at the old subdomains

Reports external links that don't answer 2xx/3xx, and mockup links to files that don't exist.
"""
import concurrent.futures as cf, glob, os, re, sys, urllib.request, urllib.error, urllib.parse

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FILES = (glob.glob(os.path.join(ROOT, "classic", "*.html")) + glob.glob(os.path.join(ROOT, "classic", "*.js"))
         + glob.glob(os.path.join(ROOT, "wordpress", "aoir-classic", "**", "*.*"), recursive=True)
         + glob.glob(os.path.join(ROOT, "wordpress", "aoir-spir", "*.php")))
FILES = [f for f in FILES if f.endswith((".html", ".php", ".js", ".json")) and "/data/" not in f]
OLD = ("members.aoir.org", "lists.aoir.org", "spir.aoir.org", "shop.aoir.org")
SKIP = ("fonts.googleapis.com", "fonts.gstatic.com", "schemas.wp.org", "playground.wordpress.net", "www.w3.org",
        "storefront-api.fourthwall.com", "imgproxy.fourthwall.dev", "example.edu", "new-site.example")

urls, local, old_refs = {}, [], []
for f in FILES:
    text = open(f, encoding="utf-8", errors="ignore").read()
    rel = os.path.relpath(f, ROOT)
    for u in re.findall(r'https?://[^\s"\'<>)\\]+', text):
        u = u.rstrip(".,;")
        if any(s in u for s in SKIP) or "{" in u or "$" in u:
            continue
        urls.setdefault(u, set()).add(rel)
        if any(o in u for o in OLD):
            old_refs.append((rel, u))
    if f.endswith(".html") and "/classic/" in f:
        for h in re.findall(r'(?:href|src)="([^"]+)"', text):
            h = h.split("#")[0].split("?")[0]
            if not h or ":" in h or h.startswith(("/", "'", "+")) or "<" in h:
                continue
            if not os.path.exists(os.path.join(os.path.dirname(f), h)):
                local.append((rel, h))


def check(u):
    req = urllib.request.Request(u, method="GET", headers={"User-Agent": "aoir-link-check/0.1"})
    try:
        with urllib.request.urlopen(req, timeout=20) as r:
            return u, r.status
    except urllib.error.HTTPError as e:
        return u, e.code
    except Exception as e:
        return u, type(e).__name__


bad = []
with cf.ThreadPoolExecutor(8) as ex:
    for u, code in ex.map(check, sorted(urls)):
        if not (isinstance(code, int) and code < 400):
            bad.append((code, u))

print(f"{len(urls)} external links checked, {len(bad)} problems")
for code, u in bad:
    print(f"  {code}  {u}   (in {', '.join(sorted(urls[u]))})")
print(f"{len(local)} missing mockup files")
for f, h in local:
    print(f"  {f}: {h}")
if "--old" in sys.argv:
    print(f"{len(old_refs)} links to the old subdomains")
    for f, u in old_refs:
        print(f"  {f}: {u}")
