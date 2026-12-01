"""Builds the logo files and the preview sheets of the Trama brand.

Text is drawn as outlines, so the SVG files need no font installed.

Usage:
    python3 brand/tools/build.py <fonts-dir> brand

<fonts-dir> must hold these files, all under the SIL Open Font License:
    JetBrainsMono-Regular.ttf, JetBrainsMono-Bold.ttf, JetBrainsMono-ExtraBold.ttf
    Inter-Regular.ttf, Inter-SemiBold.ttf

Requires fonttools.
"""

import os
import sys

from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont

FONTS_DIR, OUT = sys.argv[1], sys.argv[2]

BLACK, CHARCOAL, LINE_DARK = '#0A0A0A', '#171717', '#2E2E2E'
LIME, GREY, BONE = '#C8F03C', '#A3A3A3', '#F2F2F0'
WHITE, LINE_LIGHT, GREY_DARK = '#FFFFFF', '#D9D9D4', '#5C5C5C'

# The symbol: five basket-weave tiles forming a T, on a 64 unit grid.
BODY = [(4, 4, 16, 6), (4, 14, 16, 6), (44, 4, 16, 6), (44, 14, 16, 6),
        (24, 24, 16, 6), (24, 34, 16, 6), (24, 44, 6, 16), (34, 44, 6, 16)]
ACCENT = [(24, 4, 6, 16), (34, 4, 6, 16)]


class Face:
    def __init__(self, file_name):
        self.font = TTFont(os.path.join(FONTS_DIR, file_name))
        self.glyphs = self.font.getGlyphSet()
        self.cmap = self.font.getBestCmap()
        self.upm = self.font['head'].unitsPerEm
        self.cap = self.font['OS/2'].sCapHeight

    def width(self, text, size, tracking=0.0):
        scale = size / self.upm
        total = sum((self.glyphs[self.cmap[ord(c)]].width + tracking * self.upm) * scale for c in text)
        return total - tracking * size if text else 0

    def text(self, text, size, x, y, fill, tracking=0.0, anchor='start'):
        """Outlined text. y is the baseline."""
        scale = size / self.upm
        if anchor == 'middle':
            x -= self.width(text, size, tracking) / 2
        elif anchor == 'end':
            x -= self.width(text, size, tracking)
        parts = []
        for char in text:
            name = self.cmap[ord(char)]
            pen = SVGPathPen(self.glyphs, ntos=lambda v: f'{v:.2f}'.rstrip('0').rstrip('.'))
            self.glyphs[name].draw(TransformPen(pen, (scale, 0, 0, -scale, x, y)))
            commands = pen.getCommands()
            if commands:
                parts.append(commands)
            x += (self.glyphs[name].width + tracking * self.upm) * scale
        return f'<path fill="{fill}" d="{" ".join(parts)}"/>'


MONO = Face('JetBrainsMono-Regular.ttf')
MONO_BOLD = Face('JetBrainsMono-Bold.ttf')
MONO_XBOLD = Face('JetBrainsMono-ExtraBold.ttf')
SANS = Face('Inter-Regular.ttf')
SANS_BOLD = Face('Inter-SemiBold.ttf')


def rect(x, y, w, h, fill, extra=''):
    return f'<rect x="{x:g}" y="{y:g}" width="{w:g}" height="{h:g}" fill="{fill}"{extra}/>'


def rects(items, fill):
    return ''.join(rect(x, y, w, h, fill) for x, y, w, h in items)


def symbol(body, accent):
    return rects(BODY, body) + rects(ACCENT, accent)


def group(content, x=0, y=0, scale=1.0, extra=''):
    return f'<g transform="translate({x:g} {y:g}) scale({scale:g})"{extra}>{content}</g>'


def label(text, x, y, fill=GREY, anchor='start'):
    return MONO_BOLD.text(text.upper(), 11, x, y, fill, tracking=0.08, anchor=anchor)


WORDMARK_CAP = 34
WORDMARK_SIZE = WORDMARK_CAP / MONO_XBOLD.cap * MONO_XBOLD.upm
WORDMARK_WIDTH = MONO_XBOLD.width('TRAMA', WORDMARK_SIZE, 0.02)
LOCKUP_WIDTH = 64 + 18 + WORDMARK_WIDTH


def wordmark(fill, x=0, baseline=WORDMARK_CAP):
    return MONO_XBOLD.text('TRAMA', WORDMARK_SIZE, x, baseline, fill, tracking=0.02)


def lockup(body, accent, light=False):
    tile = rect(20, 0, 24, 24, LIME) if light else ''
    return tile + symbol(body, accent) + wordmark(body, 64 + 18, 32 + WORDMARK_CAP / 2)


def svg(width, height, content, title):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {width:g} {height:g}" '
            f'width="{width:g}" height="{height:g}" role="img" aria-label="{title}">'
            f'<title>{title}</title>{content}</svg>\n')


def write(folder, name, content):
    path = os.path.join(OUT, folder)
    os.makedirs(path, exist_ok=True)
    with open(os.path.join(path, name), 'w') as handle:
        handle.write(content)


# ---------------------------------------------------------------- logo files

def build_logos():
    w = round(LOCKUP_WIDTH + 4)
    write('logo', 'symbol.svg', svg(64, 64, symbol(BONE, LIME), 'Trama'))
    write('logo', 'symbol-black.svg', svg(64, 64, symbol(BLACK, BLACK), 'Trama'))
    write('logo', 'symbol-bone.svg', svg(64, 64, symbol(BONE, BONE), 'Trama'))
    write('logo', 'symbol-on-light.svg', svg(64, 64, rect(20, 0, 24, 24, LIME) + symbol(BLACK, BLACK), 'Trama'))
    write('logo', 'favicon.svg', svg(64, 64, rect(0, 0, 64, 64, BLACK) + group(symbol(BONE, LIME), 8, 8, 0.75), 'Trama'))
    write('logo', 'lockup.svg', svg(w, 64, lockup(BONE, LIME), 'Trama'))
    write('logo', 'lockup-black.svg', svg(w, 64, lockup(BLACK, BLACK), 'Trama'))
    write('logo', 'lockup-bone.svg', svg(w, 64, lockup(BONE, BONE), 'Trama'))
    write('logo', 'lockup-on-light.svg', svg(w, 64, lockup(BLACK, BLACK, light=True), 'Trama'))
    write('logo', 'wordmark.svg', svg(round(WORDMARK_WIDTH), WORDMARK_CAP, wordmark(BONE), 'Trama'))


# ------------------------------------------------------------ preview sheets

W = 1200


def sheet_hero():
    h = 360
    scale = 2.2
    x = (W - LOCKUP_WIDTH * scale) / 2
    content = rect(0, 0, W, h, BLACK)
    content += group(lockup(BONE, LIME), x, 86, scale)
    content += MONO_BOLD.text('Business logic first framework.', 22, W / 2, 292, GREY, anchor='middle')
    write('preview', 'hero.svg', svg(W, h, content, 'Trama, the logo on black'))


def sheet_logo():
    h, gap = 280, 24
    pw = (W - 2 * gap) / 3
    scale = 1.25
    panels = [
        (BLACK, lockup(BONE, LIME), 'On dark, the default', GREY, f' stroke="{LINE_DARK}"'),
        (LIME, lockup(BLACK, BLACK), 'On lime', BLACK, ''),
        (BONE, lockup(BLACK, BLACK, light=True), 'On light', GREY_DARK, ''),
    ]
    content = ''
    for index, (bg, mark, caption, caption_fill, extra) in enumerate(panels):
        x = index * (pw + gap)
        content += rect(x + 0.5, 0.5, pw - 1, h - 1, bg, extra)
        content += group(mark, x + (pw - LOCKUP_WIDTH * scale) / 2, (h - 64 * scale) / 2, scale)
        content += label(caption, x + 20, h - 20, caption_fill)
    write('preview', 'logo.svg', svg(W, h, content, 'The logo on dark, on lime and on light'))


def sheet_palette():
    gap, top = 16, 200
    sw = (W - 5 * gap) / 6
    main = [
        ('Black', BLACK, 'Background', BONE, True),
        ('Charcoal', CHARCOAL, 'Surfaces, code', BONE, True),
        ('Line', LINE_DARK, 'Borders', BONE, False),
        ('Lime', LIME, 'The only accent', BLACK, False),
        ('Grey', GREY, 'Secondary text', BLACK, False),
        ('Bone', BONE, 'Text', BLACK, False),
    ]
    content = rect(0, 0, W, 330, BLACK)
    for index, (name, value, role, ink, bordered) in enumerate(main):
        x = index * (sw + gap)
        extra = f' stroke="{LINE_DARK}"' if bordered else ''
        content += rect(x + 0.5, 0.5, sw - 1, top - 1, value, extra)
        content += MONO_BOLD.text(name, 16, x + 16, top - 62, ink)
        content += MONO.text(value, 13, x + 16, top - 40, ink)
        content += SANS.text(role, 12, x + 16, top - 18, ink)
    content += label('Light theme only', 0, top + 44)
    content += label('Signal, diagrams only', 4 * (sw + gap), top + 44)
    for index, (name, value) in enumerate((('Red on dark', '#FF4D4D'), ('Red on light', '#D93025'))):
        x = (4 + index) * (sw + gap)
        content += rect(x, top + 60, sw, 70, value)
        content += MONO_BOLD.text(name, 13, x + 16, top + 88, BLACK if index == 0 else WHITE)
        content += MONO.text(value, 11, x + 16, top + 110, BLACK if index == 0 else WHITE)
    light = [
        ('White', WHITE, 'Surfaces', BLACK),
        ('Line, light', LINE_LIGHT, 'Borders', BLACK),
        ('Grey, dark', GREY_DARK, 'Secondary text', WHITE),
    ]
    for index, (name, value, role, ink) in enumerate(light):
        x = index * (sw + gap)
        y = top + 60
        content += rect(x, y, sw, 70, value)
        content += MONO_BOLD.text(name, 13, x + 16, y + 28, ink)
        content += MONO.text(value + '  ' + role, 11, x + 16, y + 50, ink)
    write('preview', 'palette.svg', svg(W, 330, content, 'The colour palette'))


def sheet_type():
    h = 400
    content = rect(0, 0, W, h, BLACK)
    content += label('Titles, navigation, buttons, labels', 40, 52, LIME)
    content += MONO_XBOLD.text('Titles are set in code.', 60, 40, 128, BONE, tracking=-0.02)
    content += MONO.text('JetBrains Mono, 800', 13, 40, 160, GREY)
    content += rect(40, 196, W - 80, 1, LINE_DARK)
    content += label('Running text', 40, 240, LIME)
    lines = ['Running text is set in a neutral sans, so a long', 'page stays easy to read. The code typeface is', 'for titles, never for prose.']
    for index, line in enumerate(lines):
        content += SANS.text(line, 18, 40, 276 + index * 28, BONE)
    content += SANS.text('Inter, 400 and 600', 13, 40, 372, GREY)
    content += label('Code', 640, 240, LIME)
    content += rect(640.5, 256.5, 519, 88, CHARCOAL, f' stroke="{LINE_DARK}"')
    content += MONO.text('$block', 15, 660, 292, GREY) + MONO.text('->table(', 15, 660 + MONO.width('$block', 15), 292, BONE)
    content += MONO.text('    CustomerTable::class)', 15, 660, 318, BONE)
    content += MONO.text('JetBrains Mono, 400', 13, 640, 372, GREY)
    write('preview', 'type.svg', svg(W, h, content, 'The typefaces'))


def sheet_symbol():
    h, scale, ox, oy = 440, 5, 60, 70
    content = rect(0, 0, W, h, BLACK)
    content += label('Construction, on a 64 unit grid', ox, 40, LIME)
    for step in range(0, 65, 4):
        position = step * scale
        content += rect(ox + position, oy, 0.5, 64 * scale, LINE_DARK)
        content += rect(ox, oy + position, 64 * scale, 0.5, LINE_DARK)
    content += group(symbol(BONE, LIME), ox, oy, scale)
    notes = [('Tile', '16'), ('Bar', '6'), ('Gap inside a tile', '4'), ('Gap between tiles', '4')]
    for index, (name, value) in enumerate(notes):
        y = oy + 28 + index * 44
        content += MONO_XBOLD.text(value, 26, ox + 64 * scale + 36, y, LIME)
        content += SANS.text(name, 14, ox + 64 * scale + 84, y - 4, BONE)

    cx, cy, cs = 640, 70, 2.5
    margin = 16 * cs
    content += label('Clear space: one tile on every side', cx, 40, LIME)
    content += rect(cx + 0.5, cy + 0.5, 64 * cs + 2 * margin - 1, 64 * cs + 2 * margin - 1, 'none',
                    f' stroke="{GREY}" stroke-dasharray="4 4"')
    content += group(symbol(BONE, LIME), cx + margin, cy + margin, cs)

    sx, sy = 940, 70
    content += label('Sizes', sx, 40, LIME)
    y = sy
    for size in (64, 32, 16):
        content += group(symbol(BONE, LIME), sx, y, size / 64)
        content += MONO.text(f'{size} px' + (', the smallest' if size == 16 else ''), 13, sx + 84, y + size / 2 + 5, GREY)
        y += size + 28
    content += group(rect(0, 0, 64, 64, BLACK, f' stroke="{LINE_DARK}"') + group(symbol(BONE, LIME), 8, 8, 0.75), sx, y + 8, 0.75)
    content += MONO.text('favicon', 13, sx + 84, y + 8 + 29, GREY)
    write('preview', 'symbol.svg', svg(W, h, content, 'How the symbol is built, its clear space and its sizes'))


def sheet_themes():
    h, gap = 400, 24
    pw = (W - gap) / 2
    themes = [
        ('Dark, the default', BLACK, CHARCOAL, LINE_DARK, BONE, GREY, True),
        ('Light, for long reading', BONE, WHITE, LINE_LIGHT, BLACK, GREY_DARK, False),
    ]
    content = ''
    for index, (name, bg, surface, line, text, muted, dark) in enumerate(themes):
        x = index * (pw + gap)
        content += rect(x + 0.5, 0.5, pw - 1, h - 1, bg, f' stroke="{line}"')
        content += label(name, x + 32, 44, muted)
        content += MONO_XBOLD.text('Build a list page', 30, x + 32, 96, text, tracking=-0.02)
        content += SANS.text('A page is a class with a list of blocks. The table', 15, x + 32, 134, muted)
        start = 'gets its rows from a source. See '
        content += SANS.text(start, 15, x + 32, 158, muted)
        lx = x + 32 + SANS.width(start, 15)
        link = 'how a source works'
        lw = SANS_BOLD.width(link, 15)
        content += SANS_BOLD.text(link, 15, lx, 158, LIME if dark else BLACK)
        content += rect(lx, 163, lw, 2, LIME)
        content += SANS.text('.', 15, lx + lw, 158, muted)
        content += rect(x + 32, 190, 148, 44, LIME)
        content += MONO_BOLD.text('Get started', 14, x + 32 + 74, 217, BLACK, anchor='middle')
        content += rect(x + 196.5, 190.5, 131, 43, 'none', f' stroke="{line}"')
        content += MONO_BOLD.text('Why Trama', 14, x + 196 + 66, 217, text, anchor='middle')
        code_bg = CHARCOAL if dark else BLACK
        content += rect(x + 32, 262, pw - 64, 106, code_bg, f' stroke="{LINE_DARK}"' if dark else '')
        content += MONO.text('return', 14, x + 52, 296, LIME) + MONO.text(' [', 14, x + 52 + MONO.width('return', 14), 296, BONE)
        content += MONO.text('    $block', 14, x + 52, 320, GREY)
        content += MONO.text('->table(CustomerTable::class),', 14, x + 52 + MONO.width('    $block', 14), 320, BONE)
        content += MONO.text('];', 14, x + 52, 344, BONE)
    write('preview', 'themes.svg', svg(W, h, content, 'The dark and the light theme applied'))


def sheet_misuse():
    h, gap = 240, 16
    cw = (W - 3 * gap) / 4
    rounded = ''.join(rect(x, y, w, h_, BONE, ' rx="3"') for x, y, w, h_ in BODY + ACCENT)
    recoloured = rects(BODY[:2], LIME) + rects(BODY[2:], BONE) + rects(ACCENT, GREY)
    outlined = ''.join(rect(x + 0.5, y + 0.5, w - 1, h_ - 1, 'none', f' stroke="{BONE}"') for x, y, w, h_ in BODY + ACCENT)
    cells = [
        ('Do not round it', rounded, ''),
        ('Do not rotate it', symbol(BONE, LIME), ' rotate(-18 32 32)'),
        ('Do not recolour tiles', recoloured, ''),
        ('Do not outline it', outlined, ''),
    ]
    content = ''
    for index, (caption, mark, rotation) in enumerate(cells):
        x = index * (cw + gap)
        content += rect(x + 0.5, 0.5, cw - 1, h - 1, BLACK, f' stroke="{LINE_DARK}"')
        mx, my, scale = x + (cw - 96) / 2, 44, 1.5
        content += f'<g transform="translate({mx:g} {my:g}) scale({scale:g}){rotation}">{mark}</g>'
        content += f'<path d="M{x + 20:g} 20 l14 14 m0 -14 l-14 14" stroke="{GREY}" stroke-width="2" fill="none"/>'
        content += label(caption, x + cw / 2, h - 28, GREY, anchor='middle')
    write('preview', 'misuse.svg', svg(W, h, content, 'What not to do with the symbol'))


def sheet_page_blocks():
    """The illustration of the main README: a page and the calls that build it."""
    h, fx, fy, fw, fh, pad = 620, 285, 30, 600, 560, 24
    left, right, inner = fx + pad, fx + fw - pad, fw - 2 * pad
    content = rect(0, 0, W, h, BLACK)
    content += rect(fx + 0.5, fy + 0.5, fw - 1, fh - 1, BLACK, f' stroke="{LINE_DARK}"')

    # header: title and header actions
    content += MONO_XBOLD.text('Order 1042', 22, left, fy + 48, BONE, tracking=-0.02)
    content += rect(right - 104, fy + 24, 104, 34, LIME)
    content += MONO_BOLD.text('Duplicate', 13, right - 52, fy + 46, BLACK, anchor='middle')
    content += rect(right - 104 - 12 - 64 + 0.5, fy + 24.5, 63, 33, 'none', f' stroke="{LINE_DARK}"')
    content += MONO_BOLD.text('Edit', 13, right - 104 - 12 - 32, fy + 46, BONE, anchor='middle')

    # columns with two sections, each holding a display
    top, sh, gap = fy + 82, 178, 16
    wide = (inner - gap) * 2 / 3
    narrow = inner - gap - wide
    for x, w, title, cells in ((left, wide, 'Order', 4), (left + wide + gap, narrow, 'Customer', 3)):
        content += rect(x + 0.5, top + 0.5, w - 1, sh - 1, CHARCOAL, f' stroke="{LINE_DARK}"')
        content += label(title, x + 16, top + 28, BONE)
        per_row = 2 if cells == 4 else 1
        cell_w = (w - 32) / per_row
        for index in range(cells):
            cx = x + 16 + (index % per_row) * cell_w
            cy = top + 52 + (index // per_row) * (56 if cells == 4 else 38)
            content += rect(cx, cy, 56, 6, GREY_DARK)
            content += rect(cx, cy + 14, min(cell_w - 28, 110 + 18 * (index % 3)), 10, GREY)

    # tabs
    ty = top + sh + 26
    content += MONO_BOLD.text('Items', 14, left, ty + 16, BONE)
    items_w = MONO_BOLD.width('Items', 14)
    content += MONO_BOLD.text('Comments', 14, left + items_w + 28, ty + 16, GREY)
    content += rect(left, ty + 28, inner, 1, LINE_DARK)
    content += rect(left, ty + 26, items_w, 3, LIME)

    # table
    by, row_h = ty + 46, 38
    content += rect(left + 0.5, by + 0.5, inner - 1, 34 + 4 * row_h - 1, 'none', f' stroke="{LINE_DARK}"')
    content += rect(left + 1, by + 1, inner - 2, 33, CHARCOAL)
    columns = (0, 0.42, 0.62, 0.82)
    for col in columns:
        content += rect(left + 16 + col * (inner - 32), by + 14, 48, 6, GREY)
    for row in range(4):
        ry = by + 34 + row * row_h
        content += rect(left + 1, ry, inner - 2, 1, LINE_DARK)
        for index, col in enumerate(columns):
            width = (150, 54, 40, 62)[index] - 14 * ((row + index) % 2)
            content += rect(left + 16 + col * (inner - 32), ry + 15, width, 8, GREY_DARK)

    # the calls, on each side, tied to the piece they build
    def call(text, y, side):
        if side == 'left':
            end = fx - 44
            out = MONO.text(text, 16, end, y + 5, BONE, anchor='end')
            out += rect(end + 10, y, fx - end - 13, 1, GREY_DARK) + rect(fx - 3, y - 3, 7, 7, LIME)
        else:
            start = fx + fw + 36
            out = MONO.text(text, 16, start, y + 5, BONE)
            out += rect(fx + fw + 3, y, start - fx - fw - 13, 1, GREY_DARK) + rect(fx + fw - 4, y - 3, 7, 7, LIME)
        return out

    content += call('title()', fy + 41, 'left')
    content += call('headerActions()', fy + 41, 'right')
    content += call('$block->columns()', top + 2, 'left')
    content += call("$block->section('Order')", top + 24, 'left')
    content += call("$block->section('Customer')", top + 24, 'right')
    content += call('$block->display()', top + 96, 'left')
    content += call('$block->display()', top + 96, 'right')
    content += call('$block->tabs()', ty + 12, 'left')
    content += call("$block->tab('Items')", ty + 12, 'right')
    content += call('$block->table()', by + 34 + 2 * row_h, 'left')
    write(os.path.join('..', 'docs', 'assets'), 'page-blocks.svg', svg(W, h, content, 'A page and the calls that build each of its blocks'))


build_logos()
sheet_hero()
sheet_logo()
sheet_palette()
sheet_type()
sheet_symbol()
sheet_themes()
sheet_misuse()
sheet_page_blocks()
print('done')
