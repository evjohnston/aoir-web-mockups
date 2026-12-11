# aoir.org on WordPress

Two pieces, for a fresh WordPress site rebuilt page by page:

- **`aoir-classic.zip`**: the theme. Black-and-white Mac Classic windows on an orange desktop, set entirely in Atkinson Hyperlegible. All copy is edited in the block editor.
- **`aoir-spir.zip`**: the SPIR archive plugin. All 2,021 Selected Papers of Internet Research, searchable by author, keyword, year and type.

Moving membership, AIR-L, SPIR and the shop onto aoir.org is planned in **[MIGRATION.md](MIGRATION.md)**.

Requires WordPress 6.6 or newer. Neither piece has been run in real WordPress yet, so test on a staging site first.

## Install

1. Appearance → Themes → Add New Theme → Upload Theme → `aoir-classic.zip` → Activate.
   **Activating builds the site's pages** (26 of them): About, Membership, AoIR 2026, Publications, Awards and the four award pages, Ethics, Executive Committee, Members, Mailing List, Shop, Contact, plus Code of Conduct, Bylaws, Privacy, Community, Past Conferences and other pages brought over from the current aoir.org. It also sets Home and News as the front page and posts page. Pages that already exist are never touched. See and rebuild them under **Appearance → AoIR setup**.
2. Plugins → Add New → Upload Plugin → `aoir-spir.zip` → Activate, then **Tools → Import SPIR papers → Import Papers** (a few minutes; keep the page open).
3. Settings → Permalinks → Save (this makes `/spir/` work).

Pages brought over from the current aoir.org arrive as a single "Classic" block: select it and choose "Convert to blocks". Their images still load from the current aoir.org until they're uploaded to the new site.

The menu bar and footer link to the same addresses as the current site (`/about/`, `/membership/`, `/codeofconduct/` and so on). Reuse those slugs, and old links keep working when the domain moves over.

## Editing

- **Page text:** edit the page as usual. Ordinary pages appear in a window with a membership box beside them.
- **Home page, menu bar, desktop icons, footer:** Appearance → Editor → Templates → Front Page, or Patterns → Template parts.
- **Windows** are Group blocks with the style "Window" or "Note". The title-bar text is the block's name (List View → ⋮ → Rename). `%title%` means the page's title and `%section%` its top-level parent.
- **Window width:** select the window and change "Column span" (out of 12).
- **Other styles:** Dithered band, Inset box (Group); Chip, Slab (Paragraph); Ruled (List); Finder list (Table, RSS); Default (ringed) (Button).
- **Desktop colour:** Appearance → Editor → Styles → Colors → "Desktop (orange)".
- **Desktop icons** take their picture from the link's CSS class: `aoir-icon-home`, `-about`, `-news`, `-conference`, `-publications`, `-membership`, `-awards`, `-ethics`, `-members`, `-mail`, `-shop`.
- **Conference pictures:** the Conference page has a picture of each host city, in pure black and white to match the windows (photos from Wikimedia Commons, credited under "Photo credits" on the page). A picture at the top of a window uses the Image style "Window header picture". To add a new city, put its photo in `tools/build_conference_photos.py` in the mockup repo and run it: plain photos uploaded straight to WordPress stay in colour.
- **Resizing:** drag the grow box in a window's bottom-right corner to resize it; the window you click comes to the front. Same rules as dragging (wide screens, not in Readable view). Double-click the title bar to put it back.
- **Long lists** (News, AIR-L threads, Finder tables) scroll inside their window, up to 540px tall.
- **Community photos:** the Photo Archive page (`/photos/`) shows members' photos and has an upload form for members; uploads wait under **Media → Community photos** until an editor approves them (admins get an email). Approved photos are drawn in black and white, with colour on hover, and fill the **Scrapbook** windows (`[aoir_scrapbook]`) on the home, Conference and Mailing List pages, which move to the next photo every 6 seconds (they pause on hover and for "reduce motion"). Until the first photo is approved, stand-in photos from Wikimedia Commons are shown. Needs the GD image library, which most hosts have.
- **Wild Apricot** stays the membership system and appears inside the site: membership levels (from its API) and events (from its public events page) drawn by the theme, and its join, profile, event registration and donation forms embedded in windows. Set it up under **Settings → Wild Apricot** (steps in [MIGRATION.md](MIGRATION.md#3-membership-wild-apricot-shown-inside-aoirorg)).
- **Photo style:** Media → Community photos → Photo style switches every picture on the site between black and white (colour on hover) and plain colour.
- **Shop browsing:** `[aoir_shop browse="yes"]` lists every product with Collection and Type buttons. Fourthwall has no product types, so Type is guessed from product names (tee, hoodie, mug…); change the words with the `aoir_shop_kinds` filter.
- **Staff contacts:** the "Professional staff contacts" pattern.
- **Dragging:** windows can be dragged around by their title bar, as in the mockup (mouse or touch, wide screens only; off in Readable view). Double-click a title bar to put a window back. Positions aren't saved.
- **Take me back:** the button in the bottom-right corner shows AoIR in the eight past aoir.org designs. Their menus link to the real pages on the new site. Turn it off with `add_filter( 'aoir_time_machine', '__return_false' );`.

## Members-only content

- A page using the **Members area** template is visible only to current members (and editors). Everyone else gets a window with Log In and Join buttons; lapsed members get Renew. Its text is also kept out of the REST API, feeds, excerpts and search.
- The **Members only** block hides part of any page, optionally for particular levels only.
- "Current member" comes from Wild Apricot through the **Wild Apricot Login** plugin: Settings → AoIR members lists which of its level roles count. (The theme also understands Paid Memberships Pro levels, if AoIR ever moves membership into WordPress.)

## Shop

Settings → AoIR shop → paste the Fourthwall storefront token. Products appear wherever the `[aoir_shop]` shortcode or the Shop page pattern is used, refreshed hourly. Buying completes on Fourthwall.

## Accessibility

Done:
- **One font, Atkinson Hyperlegible**, which was designed for low-vision readers and is bundled with the theme. No pixel or decorative fonts. Body text is 17px.
- **Readable view** button in the menu bar: bigger text, no patterns or shadows, one column. It's on automatically for anyone whose system asks for more contrast, and remembered after that.
- Contrast: black on the orange is 7.4:1, and black on white 21:1. Links are always underlined, so nothing depends on colour alone.
- Strong focus rings (black with a white halo); rows highlight on keyboard focus as well as hover.
- **Headings:** every window title is a real heading, unless the window has its own heading, in which case the title bar is hidden from screen readers. Screen-reader users can jump window to window.
- The collapse button on each window is a real button that says what it does ("Collapse News").
- The desktop icons repeat the menu bar, so they're out of the tab order and hidden from screen readers. Keyboard users don't tab through the same links twice.
- Plain labels ("Membership", "At a glance", "Type") instead of Mac in-jokes.
- Motion off for anyone with "reduce motion" set. The menu-bar clock and the fake scrollbars are gone. Window dragging is cosmetic only, so nothing depends on it.
- Forms have visible labels; search results announce how many papers match.

Still to do before launch:
- Test with VoiceOver, NVDA and keyboard only, and at 200% and 400% zoom.
- Run axe or WAVE on finished pages.
- Alt text for any images added to pages. Committee photos sit beside the person's name, so they're marked decorative.
- Captions and transcripts for lecture recordings.

## Try it

[Open in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://www.emersonjohnston.org/aoir-web-mockups/wordpress/aoir-classic/blueprint.json): a throwaway WordPress in the browser with the theme and demo pages. It works once this repo is on GitHub Pages. Or upload the zips to Playground or a local WordPress (the Studio app or LocalWP) by hand.

## Rebuild the zips

```
cd wordpress
rm -f aoir-classic.zip aoir-spir.zip
zip -rq aoir-classic.zip aoir-classic -x '*.DS_Store'
zip -rq aoir-spir.zip aoir-spir -x '*.DS_Store'
```

To refresh SPIR data: `python3 tools/harvest_spir.py && python3 tools/parse_spir.py`, then copy `data/spir.json` into `aoir-spir/data/`.
