# AoIR web mockups

The redesign of aoir.org, in two forms:

- `classic/`: the chosen design as static HTML (1-bit Mac Classic windows on an orange desktop, all text in Atkinson Hyperlegible). Open any `.html` file, or view on GitHub Pages. Includes the members area (`members.html`), AIR-L (`airl.html`), the full SPIR archive (`spir.html`), the shop (`shop.html`) and the executive committee (`committee.html`).
- `wordpress/`: the WordPress theme (`aoir-classic.zip`) and SPIR plugin (`aoir-spir.zip`). See [wordpress/README.md](wordpress/README.md) and the plan for moving membership, AIR-L, SPIR and the shop onto aoir.org in [wordpress/MIGRATION.md](wordpress/MIGRATION.md).
- `data/`: the SPIR records harvested from spir.aoir.org.
- `archive/`: the earlier options (`windowed/`, `flat/`, `neon/`), frozen for reference.
- `timemachine/`: today's content in old aoir.org designs, opened from the "Take me back" button.
- `index.html`: the landing page.

In `classic/`, the header, footer and desktop icons are injected by `site.js`, and all styling lives in `style.css`. Append `?bg=<hex>` to a page URL to try another desktop colour, e.g. `classic/index.html?bg=0d97b0`.

Tools:
- `tools/a11y.py`: the accessibility pass for mockup pages (headings, collapse buttons, skip link, font). The build scripts run it automatically.
- `tools/build_awards.py`, `tools/build_committees.py`: regenerate the award and past-committee pages.
- `tools/build_community_photos.py`: the stand-in community photos for the Scrapbook windows and the Photo Archive (`classic/photos.html`).
- `tools/build_conference_photos.py`: the black-and-white pictures of each conference city (photos from Wikimedia Commons, dithered to 1-bit) and the Past Conferences window built from them, in the mockup and the theme.
- `tools/harvest_spir.py`, `tools/parse_spir.py`: download SPIR from spir.aoir.org and build the data files.
- `tools/check_links.py`: check every link in the mockup, theme and plugin.
