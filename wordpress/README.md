# aoir.org on WordPress

Two pieces, for a fresh WordPress site rebuilt page by page:

- **`aoir-classic.zip`**: the theme. Black-and-white Mac Classic windows on an orange desktop, set entirely in Atkinson Hyperlegible. All copy is edited in the block editor.
- **`aoir-spir.zip`**: the SPIR archive plugin. All 2,021 Selected Papers of Internet Research, searchable by author, keyword, year and type.

Moving membership, AIR-L, SPIR and the shop onto aoir.org is planned in **[MIGRATION.md](MIGRATION.md)**.

Requires WordPress 6.6 or newer. Neither piece has been run in real WordPress yet, so test on a staging site first.

## Install

1. Appearance → Themes → Add New Theme → Upload Theme → `aoir-classic.zip` → Activate.
2. Plugins → Add New → Upload Plugin → `aoir-spir.zip` → Activate. Then import the papers (MIGRATION.md, section 1).
3. Settings → Reading: a static homepage (any page; the theme draws its own front page), with **News** as the posts page.
4. Settings → Permalinks → Save (this makes `/spir/` work).
5. Create pages and insert the matching pattern (block inserter → Patterns → AoIR):

   | Page | Slug | Template | Pattern |
   |---|---|---|---|
   | Members | `members` | Members area (members only) | Members area dashboard |
   | Mailing List | `mailing-lists` | Page, full width | AIR-L hub page |
   | Shop | `shop` | Page, full width | Shop page |
   | Executive Committee | `executivecommittee` | Page, full width | Executive committee with biographies |

   SPIR needs no page: the plugin serves `/spir/` and a page for each paper.

The menu bar and footer link to the same addresses as the current site (`/about/`, `/membership/`, `/codeofconduct/` and so on). Reuse those slugs, and old links keep working when the domain moves over.

## Editing

- **Page text:** edit the page as usual. Ordinary pages appear in a window with a membership box beside them.
- **Home page, menu bar, desktop icons, footer:** Appearance → Editor → Templates → Front Page, or Patterns → Template parts.
- **Windows** are Group blocks with the style "Window" or "Note". The title-bar text is the block's name (List View → ⋮ → Rename). `%title%` means the page's title and `%section%` its top-level parent.
- **Window width:** select the window and change "Column span" (out of 12).
- **Other styles:** Dithered band, Inset box (Group); Chip, Slab (Paragraph); Ruled (List); Finder list (Table, RSS); Default (ringed) (Button).
- **Desktop colour:** Appearance → Editor → Styles → Colors → "Desktop (orange)".
- **Desktop icons** take their picture from the link's CSS class: `aoir-icon-home`, `-about`, `-news`, `-conference`, `-publications`, `-membership`, `-awards`, `-ethics`, `-members`, `-mail`, `-shop`.
- **Staff contacts:** the "Professional staff contacts" pattern.

## Members-only content

- A page using the **Members area** template is visible only to current members (and editors). Everyone else gets a window with Log In and Join buttons; lapsed members get Renew. Its text is also kept out of the REST API, feeds, excerpts and search.
- The **Members only** block hides part of any page, optionally for particular levels only.
- "Current member" means an active **Paid Memberships Pro** level, once PMPro is installed. Settings → AoIR members can narrow that to particular levels and sets the account, renewal and join pages. (It also still works with the Wild Apricot Login plugin, if that's ever needed during the switch.)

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
- Motion off for anyone with "reduce motion" set. Window dragging, the menu-bar clock and the fake scrollbars are gone.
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
