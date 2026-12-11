# Moving everything onto aoir.org

Goal: one site. Membership, AIR-L, SPIR and the shop all appear on the new aoir.org, and the old addresses keep working through redirects. Wild Apricot stays AoIR's membership system; aoir.org shows it in its own windows.

| Today | Moves to | What it takes | State |
|---|---|---|---|
| spir.aoir.org (OJS) | aoir.org/spir/ | `aoir-spir` plugin + import | **Built**, needs a real WordPress test |
| shop.aoir.org (Fourthwall) | aoir.org/shop/ | Storefront token | **Built**, needs the token |
| members.aoir.org (Wild Apricot) | shown inside aoir.org/membership/, /members/, /events/, /donate/ | Wild Apricot Login plugin + an API key | **Built**, needs the plugin, key and CSS |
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

## 3. Membership: Wild Apricot, shown inside aoir.org

**Wild Apricot stays the membership system.** Dues, renewals (15 January), receipts, event registration and donations all keep running there, with no data to move and no cards to re-enter. aoir.org shows it in its own windows, so members never feel they've left the site.

| What | On aoir.org | How |
|---|---|---|
| Logging in | aoir.org's Log In | **Wild Apricot Login** plugin: members sign in with their members.aoir.org account |
| Members-only pages, recordings, photo uploads | Members area template, Members-only block | Settings → AoIR members lists which Wild Apricot level roles count as members |
| Membership levels and dues | Membership page, drawn by the theme | Wild Apricot API (`[aoir_wa_levels]`) |
| Join | Membership page, "Join AoIR" window | Wild Apricot's application form, embedded |
| Profile, renewal, receipts | Members page, "My Membership" window | Wild Apricot's profile, embedded |
| Member directory | Not used yet (AoIR has none). If one is set up, add its page under Settings → Wild Apricot and a window with `[aoir_wa_widget name="directory"]` | Wild Apricot's directory, embedded (its privacy settings apply) |
| Events | Conference and Events pages (Events is in the menu bar), drawn by the theme; picking an event opens its registration form on /events/ | Wild Apricot's public events feed and page, or the API if a key is set (`[aoir_wa_events]`), + the event's form, embedded |
| Donations | Donate page | Wild Apricot's donation form, embedded |

The embedded forms are Wild Apricot's own, so payment and personal details never touch WordPress. They take their look from Wild Apricot; the theme's **assets/wildapricot-widgets.css** makes them black and white in Atkinson Hyperlegible to match.

**Steps**
1. Install and activate **Wild Apricot Login** (Plugins → Add New). In Wild Apricot → Settings → Security → Authorized applications, add a *WordPress* application for single sign-on and paste its API key, Client ID and Client secret into the plugin. Turn on its role sync.
2. Settings → AoIR members: list the roles the plugin created for current members (one per level).
3. Wild Apricot → Settings → Security → Authorized applications → add a *Server application* with read-only access, and paste its API key into **Settings → Wild Apricot** on aoir.org. It's optional: without it the dues show the published prices, and events are read from the events page's public feed.
4. On the same settings page, check each page's address on members.aoir.org (Join `join`, Profile `Sys/Profile`, Events `page-1446872`, Donate `donate`; Member directory stays empty until AoIR has one). The page shows the widget address it will embed.
5. Copy the CSS shown at the bottom of Settings → Wild Apricot into Wild Apricot → Website → Settings → CSS customization.
6. Test in Safari and Firefox, logged in and out. Wild Apricot widgets need cookies from members.aoir.org; because it's under aoir.org, browsers should allow them, but check. If a browser blocks one, the window shows a link to open the form on members.aoir.org.
7. Keep members.aoir.org running: it's where the forms live. Point links in emails and old pages at the aoir.org pages instead.

**If AoIR ever moves off Wild Apricot**, the theme also understands Paid Memberships Pro levels (inc/members.php), so the members-only parts keep working; only the embedded windows would change.

## 4. AIR-L (lists.aoir.org) → aoir.org/mailing-lists/

AIR-L has 7,500+ subscribers. **Mailman should keep doing the sending** in the background: WordPress isn't built to deliver to thousands of people (bounces, spam filtering, email authentication). Everything people *see* moves onto aoir.org:

- **Archive:** every message since the list began, readable and searchable on aoir.org. One-off import from Mailman's archive export (mbox), then new messages added automatically (Mailman can copy each post to the site, or the site can check hourly). Email addresses are hidden, as they are now.
- **Subscribe form** on aoir.org, and **your settings** (each message, daily digest, pause, unsubscribe, change address) in each person's aoir.org account, talking to Mailman behind the scenes through its REST API.
- lists.aoir.org's web pages then redirect to the matching aoir.org pages. Old archive links go to the same message on aoir.org.

**What's needed:** whoever runs the lists server enables secure access to Mailman's REST API for the new site (a username, a password, and a firewall rule for the site's address), plus a one-off archive export. With that, it's a small plugin. Until then the theme shows the latest threads from the list's public feed.

## Keeping old links working

Every old address should 301-redirect to its new home, so bookmarks, citations, search results and links in old emails keep working:
- **SPIR:** handled by the `aoir-spir` plugin once the domain points at the new site.
- **lists.aoir.org:** point its DNS at the new site and add a redirect list (the Redirection plugin is the easy way); see section 4. **members.aoir.org** stays where it is, since the embedded forms live there.
- **Inside page content:** when pages are rebuilt, link to the new aoir.org addresses (`/spir/…`, `/membership/`, `/mailing-lists/`), not the old subdomains.
- **Domain move:** if the new site is built on a temporary address, replace *only that full address* (`https://new-site.example` → `https://aoir.org`) when going live. Never search-and-replace a bare `aoir.org`, or `lists.aoir.org` turns into `lists.lists.aoir.org`.
- **Check:** run `python3 tools/check_links.py` before and after going live to test every link in the theme, plugin and mockup.
