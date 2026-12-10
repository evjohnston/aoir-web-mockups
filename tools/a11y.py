"""Accessibility pass for the Classic mockup pages.

Run on its own to fix every page in classic/, and called by the build scripts
on the pages they generate. Safe to run more than once.

What it does to each page:
- loads Atkinson Hyperlegible, the only font on the site
- adds a "Skip to content" link
- window title bars: one real collapse button (with aria-expanded and a label naming
  the window) instead of two unlabeled boxes
- window titles become <h2> headings, unless the window already has its own
  h1/h2, in which case the title bar is hidden from screen readers and the
  window is labelled by that heading instead
- removes the decorative fake scrollbars
"""
import glob
import html as H
import os
import re
import sys

FONTS = '<link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">'
SKIP = '<a class="skip" href="#main">Skip to content</a>'

SECTION = re.compile(r'(<section class="window[^"]*"[^>]*>)(.*?)(</section>)', re.S)
TITLEBAR = re.compile(r'<div class="titlebar">.*?</div>', re.S)
TITLE = re.compile(r'<(span|h2) class="t" id="([^"]+)"( aria-hidden="true")?>(.*?)</\1>', re.S)


def fix_window(m):
    open_tag, body, close = m.group(1), m.group(2), m.group(3)
    bar_m = TITLEBAR.search(body)
    if not bar_m:
        return m.group(0)
    bar = bar_m.group(0)
    t = TITLE.search(bar)
    if not t:
        return m.group(0)
    tid, title_html = t.group(2), t.group(4)
    title_text = H.unescape(re.sub(r'<[^>]+>', '', title_html)).strip()
    rest = body[bar_m.end():]

    own = re.search(r'<(h1|h2)( [^>]*)?>', rest)
    if own:
        idm = re.search(r'id="([^"]+)"', own.group(0))
        hid = idm.group(1) if idm else tid + 'h'
        if not idm:
            rest = rest[:own.start()] + own.group(0)[:-1] + f' id="{hid}">' + rest[own.end():]
        title = f'<span class="t" id="{tid}" aria-hidden="true">{title_html}</span>'
        open_tag = re.sub(r'aria-labelledby="[^"]*"', f'aria-labelledby="{hid}"', open_tag)
    else:
        title = f'<h2 class="t" id="{tid}">{title_html}</h2>'
        open_tag = re.sub(r'aria-labelledby="[^"]*"', f'aria-labelledby="{tid}"', open_tag)

    label = H.escape(f'Collapse {title_text}', quote=True)
    new_bar = ('<div class="titlebar"><span class="box" aria-hidden="true"></span>' + title +
               f'<button class="shade" type="button" aria-expanded="true" aria-label="{label}"></button></div>')
    open_tag = open_tag.replace(' role="region"', '')
    return open_tag + body[:bar_m.start()] + new_bar + rest + close


def fix(page):
    page = re.sub(r'<link href="https://fonts\.googleapis\.com/css2\?[^"]*" rel="stylesheet">', FONTS, page, count=1)
    if 'class="skip"' not in page:
        page = re.sub(r'(<body[^>]*>)', r'\1\n' + SKIP, page, count=1)
    page = SECTION.sub(fix_window, page)
    page = re.sub(r'\s*<div class="sb"><i>▲</i><i>▼</i></div>', '', page)
    return page


if __name__ == '__main__':
    root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    files = sys.argv[1:] or sorted(glob.glob(os.path.join(root, 'classic', '*.html')))
    for f in files:
        s = open(f, encoding='utf-8').read()
        out = fix(s)
        if out != s:
            open(f, 'w', encoding='utf-8').write(out)
            print('fixed', os.path.relpath(f, root))
