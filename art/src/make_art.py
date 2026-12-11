#!/usr/bin/env python3
"""Draws the Einvoy identity: icons, wordpress.org banners and icons, README banners (light, dark), social preview.

Mark: a white invoice sheet with a title bar, line items and a </> data tag (the structured XML inside),
and a teal disc with an arrow on the lower-right corner: the envoy that delivers it.
Rendered with headless Chrome so the SVG and Inter come out exactly. Run: python3 art/src/make_art.py
Palette and rules: art/BRAND.md. No brown: every colour is a solid navy, indigo, teal or neutral.
"""
import os
import shutil
import subprocess
import tempfile

ART = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FONT = os.path.join(ART, 'src', 'InterVariable.woff2')
CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'

NAVY, INDIGO, TEAL, WHITE = '#16215C', '#5B5BE9', '#27B9CD', '#FFFFFF'
LIGHT_BG, DARK_BG, INK, MUTED_L, MUTED_D = '#F4F6FC', '#0C1238', '#0E1433', '#454C6B', '#AEB5D6'
LINE = '#C9CEE6'

NAME = 'Einvoy'
TAGLINE = 'EU e-invoices for WooCommerce.'
SUB = 'Peppol BIS 3.0, XRechnung, ZUGFeRD and Factur-X from every order.'


def mark(bg=None, size=512, card=WHITE, rule=LINE):
    """An invoice sheet with structured lines and a { } data tag, and a teal arrow disc that sends it. 512 viewBox."""
    rect = f'<rect width="512" height="512" fill="{bg}"/>' if bg else ''
    x, y, w, h = 112, 84, 268, 344
    sheet = (f'<path d="M{x+28} {y} H{x+w-64} L{x+w} {y+64} V{y+h-28} Q{x+w} {y+h} {x+w-28} {y+h} H{x+28} '
             f'Q{x} {y+h} {x} {y+h-28} V{y+28} Q{x} {y} {x+28} {y} Z" fill="{card}"/>'
             f'<path d="M{x+w-64} {y} V{y+40} Q{x+w-64} {y+64} {x+w-40} {y+64} H{x+w} Z" fill="{rule}"/>')
    lines = (f'<rect x="{x+36}" y="{y+52}" width="120" height="22" rx="11" fill="{INDIGO}"/>'
             f'<rect x="{x+36}" y="{y+104}" width="196" height="16" rx="8" fill="{rule}"/>'
             f'<rect x="{x+36}" y="{y+138}" width="150" height="16" rx="8" fill="{rule}"/>'
             f'<rect x="{x+36}" y="{y+172}" width="176" height="16" rx="8" fill="{rule}"/>')
    # Data tag: < / > in indigo near the foot of the sheet (the structured XML inside).
    ty = y + 262
    tag = (f'<path d="M{x+66} {ty-30} L{x+38} {ty} L{x+66} {ty+30}" fill="none" stroke="{NAVY}" stroke-width="13" '
           f'stroke-linecap="round" stroke-linejoin="round"/>'
           f'<path d="M{x+112} {ty-34} L{x+92} {ty+34}" stroke="{INDIGO}" stroke-width="13" stroke-linecap="round"/>'
           f'<path d="M{x+138} {ty-30} L{x+166} {ty} L{x+138} {ty+30}" fill="none" stroke="{NAVY}" stroke-width="13" '
           f'stroke-linecap="round" stroke-linejoin="round"/>')
    # Envoy: teal disc with a white arrow, bottom-right, cut out of the background.
    cx, cy = x + w + 6, y + h - 40
    send = (f'<circle cx="{cx}" cy="{cy}" r="74" fill="{bg or DARK_BG}"/>' if bg else '') + \
           (f'<circle cx="{cx}" cy="{cy}" r="60" fill="{TEAL}"/>'
            f'<path d="M{cx-28} {cy} H{cx+24} M{cx+4} {cy-22} L{cx+26} {cy} L{cx+4} {cy+22}" fill="none" '
            f'stroke="{WHITE}" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"/>')
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="{size}" height="{size}">{rect}'
            f'{sheet}{lines}{tag}{send}</svg>')


def tile(size, radius):
    return (f'<div style="width:{size}px;height:{size}px;border-radius:{radius}px;overflow:hidden;flex:none">'
            f'{mark(NAVY, size)}</div>')


def page(w, h, bg, body):
    return f'''<!doctype html><html><head><meta charset="utf-8"><style>
@font-face{{font-family:Inter;src:url("file://{FONT}") format("woff2");font-weight:100 900}}
html,body{{margin:0;width:{w}px;height:{h}px;background:{bg};font-family:Inter,sans-serif;overflow:hidden}}
svg{{display:block}}
</style></head><body>{body}</body></html>'''


def readme_banner(dark):
    fg, muted, bg = (WHITE, MUTED_D, DARK_BG) if dark else (INK, MUTED_L, LIGHT_BG)
    return page(1200, 300, bg, f'''
<div style="display:flex;align-items:center;gap:44px;height:300px;padding:0 72px;box-sizing:border-box">
  {tile(168, 38)}
  <div>
    <div style="font-size:64px;font-weight:700;letter-spacing:-2px;color:{fg};line-height:1">{NAME}</div>
    <div style="font-size:28px;font-weight:550;color:{fg};margin-top:18px;letter-spacing:-0.3px">{TAGLINE}</div>
    <div style="font-size:22px;font-weight:450;color:{muted};margin-top:10px">{SUB}</div>
  </div>
</div>''')


def wporg_banner(scale):
    """wordpress.org plugin header: 1544x500 (scale 2) or 772x250 (scale 1). Dark navy ground, white type."""
    w, h, s = 772 * scale, 250 * scale, scale
    return page(w, h, DARK_BG, f'''
<div style="display:flex;align-items:center;gap:{34*s}px;height:{h}px;padding:0 {56*s}px;box-sizing:border-box">
  {tile(150 * s, 34 * s)}
  <div>
    <div style="font-size:{58*s}px;font-weight:700;letter-spacing:{-1.8*s}px;color:{WHITE};line-height:1">{NAME}</div>
    <div style="font-size:{23*s}px;font-weight:600;color:{WHITE};margin-top:{14*s}px;letter-spacing:{-0.3*s}px">EU e-invoices from every order</div>
    <div style="font-size:{18*s}px;font-weight:450;color:{MUTED_D};margin-top:{8*s}px">Peppol BIS 3.0 · XRechnung · ZUGFeRD / Factur-X</div>
  </div>
</div>''')


def social():
    return page(1280, 640, DARK_BG, f'''
<div style="display:flex;flex-direction:column;justify-content:center;height:640px;padding:0 96px;box-sizing:border-box">
  <div style="display:flex;align-items:center;gap:44px">
    {tile(200, 46)}
    <div style="font-size:112px;font-weight:700;letter-spacing:-3.5px;color:{WHITE};line-height:1">{NAME}</div>
  </div>
  <div style="font-size:40px;font-weight:600;color:{WHITE};margin-top:56px;letter-spacing:-0.7px">{TAGLINE}</div>
  <div style="font-size:30px;font-weight:450;color:{MUTED_D};margin-top:16px">{SUB}</div>
  <div style="display:flex;gap:28px;margin-top:44px;font-size:24px;font-weight:600">
    <span style="color:{WHITE}">Free plugin on wordpress.org · Pro add-on</span><span style="color:{MUTED_D}">by Codeboiler</span></div>
</div>''')


def render(html, out, w, h):
    d = tempfile.mkdtemp()
    try:
        src = os.path.join(d, 'p.html')
        with open(src, 'w') as f:
            f.write(html)
        subprocess.run([CHROME, '--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1',
                        f'--user-data-dir={os.path.join(d, "profile")}', f'--window-size={w},{h}',
                        f'--screenshot={out}', 'file://' + src], check=True, capture_output=True)
    finally:
        shutil.rmtree(d, ignore_errors=True)


if __name__ == '__main__':
    for name, svg in (('icon.svg', mark(NAVY)), ('mark-on-light.svg', mark(None)), ('mark-on-dark.svg', mark(None))):
        with open(os.path.join(ART, 'src', name), 'w') as f:
            f.write(svg)
    for size, name in ((512, 'icon.png'), (256, 'icon-256x256.png'), (128, 'icon-128x128.png')):
        render(page(size, size, NAVY, mark(NAVY, size)), os.path.join(ART, name), size, size)
    render(page(512, 512, DARK_BG, mark(DARK_BG)), os.path.join(ART, 'icon-dark.png'), 512, 512)
    render(page(512, 512, LIGHT_BG, mark(LIGHT_BG)), os.path.join(ART, 'icon-light.png'), 512, 512)
    render(wporg_banner(2), os.path.join(ART, 'banner-1544x500.png'), 1544, 500)
    render(wporg_banner(1), os.path.join(ART, 'banner-772x250.png'), 772, 250)
    render(readme_banner(False), os.path.join(ART, 'banner-light.png'), 1200, 300)
    render(readme_banner(True), os.path.join(ART, 'banner-dark.png'), 1200, 300)
    render(social(), os.path.join(ART, 'social-preview.png'), 1280, 640)
