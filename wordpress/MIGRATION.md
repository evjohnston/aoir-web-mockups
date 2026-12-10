# Moving everything onto aoir.org

Goal: one site. Membership, AIR-L, SPIR and the shop all live on the new aoir.org, and the old addresses keep working through redirects.

| Today | Moves to | What it takes | State |
|---|---|---|---|
| spir.aoir.org (OJS) | aoir.org/spir/ | `aoir-spir` plugin + import | **Built**, needs a real WordPress test |
| shop.aoir.org (Fourthwall) | aoir.org/shop/ | Storefront token | **Built**, needs the token |
| members.aoir.org (Wild Apricot) | aoir.org/members/, /membership/ | Paid Memberships Pro + data export | Theme ready; setup and import to do |
| lists.aoir.org (Mailman) | aoir.org/mailing-lists/ | Mailman API access + a small plugin | Planned; needs server access |

## 1. SPIR → aoir.org/spir/

**What's done.** All 2,021 SPIR records (2011–2025; 1,772 papers and 249 panels, by 3,255 authors) were downloaded from SPIR's public OAI-PMH feed into `data/spir.json`. The `aoir-spir` plugin gives WordPress:
- a "SPIR paper" type, with **authors, keywords, year and type** as filters, plus search across title, abstract, keywords and author names
- sorting by newest, oldest, title or first author, and a shareable address for every search (e.g. `/spir/?who=Mirca%20Madianou&conf=2025`)
- a page for each paper: abstract, linked authors and keywords, a PDF button, the DOI and an APA citation
- Google Scholar tags, so the papers stay indexed
- 301 redirects from every old OJS address (`/ojs/index.php/spir/article/view/15128` → the paper's new page; `…/15128/12262` → its PDF)

**Steps**
1. Upload and activate `aoir-spir.zip` (Plugins → Add New → Upload).
2. Import: **Tools → Import SPIR papers → Import Papers**. It takes a few minutes; keep the page open. Tick "Also copy every PDF" to copy all 2,000 PDFs into the Media Library (an hour or more; it can be done later). Re-running is safe, because papers are matched by their OJS ID. With command-line access, `wp aoir-spir import [--pdfs] [--limit=20]` does the same.
3. Check a handful of papers against spir.aoir.org.
4. **DOIs.** 1,400 papers have DOIs under prefix `10.5210`, which belongs to the University of Illinois Chicago library (UIC hosts SPIR's OJS). Each DOI currently points at a spir.aoir.org page. Ask UIC to update those DOI records to the new aoir.org addresses. The plugin stores every DOI, so a list for them is one export away. Until then, the redirects in step 5 keep the DOIs working.
5. When ready, point the `spir.aoir.org` DNS at the new site and add it as a domain there. The plugin's redirects take over.
6. **Decide before switching:** who handles new SPIR submissions. OJS currently runs the author-upload and editing workflow. Options: (a) keep OJS for intake only and import each year's volume with the same command, or (b) collect final papers through a WordPress form and add them as SPIR papers. SPIR is also harvested by aggregators over OAI-PMH; if that matters, add an OAI-PMH plugin or keep OJS's endpoint running.

## 2. Shop → aoir.org/shop/

Fourthwall stays the shop engine: payment, printing, shipping and returns. Its pages can't be framed, so aoir.org shows products from Fourthwall's Storefront API in the site's own style, and **Buy** completes on Fourthwall's checkout.

1. Fourthwall dashboard → Settings → For developers → copy the **storefront token** (`ptkn_…`; it's read-only and safe to publish).
2. WordPress → Settings → AoIR shop → paste it.
3. Create a "Shop" page with the **Shop page** pattern and the "Page, full width" template.

Later, the API also supports a cart on aoir.org, so people only leave for the final payment step.

## 3. Membership (members.aoir.org) → aoir.org

Recommended engine: **Paid Memberships Pro** (free core, widely used, Stripe and PayPal). The theme already treats an active PMPro level as "current member", with no other change needed.

| Wild Apricot feature | On aoir.org |
|---|---|
| Levels and dues ($65 / $45 / $15 / lifetime / institutional) | PMPro levels |
| Join, renew, auto-renew (15 January) | PMPro checkout with recurring billing |
| Profile, receipts | PMPro account page (`/membership-account/`) |
| Member directory | PMPro Member Directory add-on (members opt in) |
| Members-only pages, recordings | Members area template and Members-only block (built) |
| Conference registration | Event Tickets (or WooCommerce) with a member price, and the PMPro integration |
| Donations | GiveWP, or a PMPro donation add-on |
| Google / Microsoft / Apple sign-in | A social-login plugin |

**Steps**
1. Build the levels and pages on the new site; test with Stripe in test mode.
2. Export contacts from Wild Apricot (Contacts → Export: name, email, level, status, renewal date, and the custom fields AoIR uses).
3. Import with PMPro's "Import Members from CSV", keeping each person's level and **expiry date**, so nobody loses paid-up time.
4. **Card details can't move.** Wild Apricot won't hand over stored payment methods. Members on auto-renew have to re-enter a card at their next renewal. Email everyone before switching, with a link to set it up.
5. Email members their new login (a "set your password" link), then switch.
6. Point `members.aoir.org` DNS at the new site and redirect its common pages (`/Sys/Profile` → `/membership-account/`, `/page-1446871` (Join) → `/membership/`, `/donate` → `/donate/`, everything else → `/members/`).
7. Keep Wild Apricot read-only for a month or two, then cancel.

## 4. AIR-L (lists.aoir.org) → aoir.org/mailing-lists/

AIR-L has 7,500+ subscribers. **Mailman should keep doing the sending** in the background: WordPress isn't built to deliver to thousands of people (bounces, spam filtering, email authentication). Everything people *see* moves onto aoir.org:

- **Archive:** every message since the list began, readable and searchable on aoir.org. One-off import from Mailman's archive export (mbox), then new messages added automatically (Mailman can copy each post to the site, or the site can check hourly). Email addresses are hidden, as they are now.
- **Subscribe form** on aoir.org, and **your settings** (each message, daily digest, pause, unsubscribe, change address) in each person's aoir.org account, talking to Mailman behind the scenes through its REST API.
- lists.aoir.org's web pages then redirect to the matching aoir.org pages. Old archive links go to the same message on aoir.org.

**What's needed:** whoever runs the lists server enables secure access to Mailman's REST API for the new site (a username, a password, and a firewall rule for the site's address), plus a one-off archive export. With that, it's a small plugin. Until then the theme shows the latest threads from the list's public feed.

## Keeping old links working

Every old address should 301-redirect to its new home, so bookmarks, citations, search results and links in old emails keep working:
- **SPIR:** handled by the `aoir-spir` plugin once the domain points at the new site.
- **members.aoir.org and lists.aoir.org:** point their DNS at the new site and add a redirect list (the Redirection plugin is the easy way). Lists for both are in the sections above.
- **Inside page content:** when pages are rebuilt, link to the new aoir.org addresses (`/spir/…`, `/membership/`, `/mailing-lists/`), not the old subdomains.
- **Domain move:** if the new site is built on a temporary address, replace *only that full address* (`https://new-site.example` → `https://aoir.org`) when going live. Never search-and-replace a bare `aoir.org`, or `lists.aoir.org` turns into `lists.lists.aoir.org`.
- **Check:** run `python3 tools/check_links.py` before and after going live to test every link in the theme, plugin and mockup.
