"""The Hooli icon, and every picture made from it.

Usage: python3 scripts/pictures.py   (run from the site root; needs Pillow, and fontTools with brotli for the font)

The icon is the app's: "Ho" in Newsreader Bold inside four scan corners, cream with the o in blush, on a sage tile. Its
outlines are the app's own (~/MobileApps/hooli/src/theme/mark.ts), in a 1024-unit box, and its pictures are cut from the
app's own render (~/MobileApps/hooli/assets/icon.png, drawn by the app's scripts/icons.mjs). This script writes:
  resources/views/partials/icon-tile.blade.php   the icon inline, for the page
  resources/views/partials/wordmark.blade.php    "Hooli" in the same letters, inline
  resources/fonts/Newsreader-Bold-Tiles.woff2    the letters of the hormones' tiles, and nothing else
  public/favicon.svg, favicon.ico, apple-touch-icon.png, images/icon-192.png, images/icon-512.png
  public/images/og.jpg, og-fr.jpg                 the share picture in each language, 1200x630
  public/images/logo/                            the logo files: icon, Ho alone, icon with the wordmark, as SVG and PNG
"""
import pathlib

from fontTools import subset
from PIL import Image, ImageDraw, ImageFont

ROOT = pathlib.Path('.')
PUBLIC = ROOT / 'public'
LOGO = PUBLIC / 'images/logo'
APP_ICON = pathlib.Path.home() / 'MobileApps/hooli/assets/icon.png'
NEWSREADER = ROOT / 'scripts/fonts/Newsreader.ttf'
NEWSREADER_BOLD = ROOT / 'scripts/fonts/Newsreader-Bold.ttf'  # the app's: @expo-google-fonts/newsreader, 700Bold
FIGTREE = ROOT / 'scripts/fonts/Figtree.ttf'
SCALE = 4  # drawn at four times the size, then reduced, for smooth edges

# The palette (resources/css/app.css).
PAPER = '#F4F0E9'
CREAM = '#FCF8F2'
SAGE_DEEP = '#3D5A46'
PINE = '#23392C'
INK = '#17201A'
INK_2 = '#59635C'
BLUSH = '#F2C4B3'

# The mark, as the app draws it (src/theme/mark.ts), in a 1024x1024 box: the corners are a 44-unit stroke.
BOX = 1024
TILE_RADIUS = 266  # the app's Mark component
CORNERS = 'M104 272V200Q104 104 200 104H272M752 104H824Q920 104 920 200V272M920 752V824Q920 920 824 920H752M272 920H200Q104 920 104 824V752'
H = ('M319.9 644.5 355.5 657.9V671.3H207V657.9L242.6 644.5V379.5L207 366.1V352.7H355.5V366.1L319.9 379.5ZM539.3 644.5 '
     '574.7 657.9V671.3H426.4V657.9L461.8 644.5V379.5L426.4 366.1V352.7H574.7V366.1L539.3 379.5ZM277.7 525.4V491.7H504.5V525.4Z')
O = ('M702.9 648.7Q715.9 648.7 725.3 641.6Q734.7 634.6 739.8 618.5Q744.9 602.5 744.9 575.4Q744.9 544.8 739.9 524.4Q735 504 '
     '725.3 493.6Q715.6 483.2 701 483.2Q688.3 483.2 678.8 490.3Q669.2 497.4 664 513.4Q658.8 529.4 658.8 556.5Q658.8 587.2 '
     '663.8 607.7Q668.7 628.2 678.6 638.5Q688.5 648.7 702.9 648.7ZM699.9 677.5Q664.7 677.5 639.4 663.9Q614.1 650.4 600.5 '
     '625.8Q587 601.3 587 568.8Q587 534.9 601.7 509.2Q616.4 483.5 642.7 469Q669 454.5 704.1 454.5Q739.2 454.5 764.6 '
     '468Q789.9 481.6 803.4 506Q817 530.4 817 563.1Q817 596.9 802.3 622.8Q787.5 648.7 761.1 663.1Q734.7 677.5 699.9 677.5Z')
# The rest of the name, on the same baseline: the second o is the first moved right.
NAME_O_SHIFT = 243.7
L = ('M1180.8 647.3 1210.3 659.1V671.3H1082.3V659.1L1111.8 647.3V396.5Q1108 392.3 1102.8 388.1Q1097.6 384 1090.6 '
     '379.9Q1083.5 375.8 1074.3 371.5V358.6L1175.4 332.9H1185.3L1180.8 385.2Z')
I = ('M1289.7 409.2Q1270.6 409.2 1259.4 398.4Q1248.2 387.5 1248.2 370.8Q1248.2 354.1 1259.4 343.5Q1270.6 332.9 1289.7 '
     '332.9Q1308.8 332.9 1319.9 343.5Q1331 354.1 1331 370.8Q1331 387.5 1319.9 398.4Q1308.8 409.2 1289.7 409.2ZM1328.6 '
     '454.5 1325.3 507.8V647.3L1354.8 659.1V671.3H1226.8V659.1L1256 647.3V512.2Q1252.9 508 1247.9 503.9Q1242.8 499.7 '
     '1236.7 495.9Q1230.5 492 1223.9 488.7V477.6L1315.4 454.5Z')
# Where the ink of the name lies: "Hooli" from the H's left to the i's right, the l's top to the o's foot.
NAME_BOX = (207, 332.9, 1355, 677.5)
CAP_TOP, BASELINE = 352.7, 671.3

# The hormones' tiles: their two letters (the app's src/kb/body.ts), the only ones the tiles' font keeps.
TILE_LETTERS = 'InTeThOePrCo'


def mark(corners: str, h: str, o: str) -> str:
    """The mark's corners and letters, in the 1024 box, in the given colours (or classes, as fill="...")."""
    return (f'<path d="{CORNERS}" fill="none" stroke="{corners}" stroke-width="44" stroke-linecap="round"/>'
            f'<path d="{H}" fill="{h}"/><path d="{O}" fill="{o}"/>')


def svg_icon() -> str:
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {BOX} {BOX}">'
            f'<rect width="{BOX}" height="{BOX}" rx="{TILE_RADIUS}" fill="{SAGE_DEEP}"/>{mark(CREAM, CREAM, BLUSH)}</svg>\n')


def name_paths(ink: str, first_o: str) -> str:
    return (f'<path d="{H}" fill="{ink}"/><path d="{O}" fill="{first_o}"/>'
            f'<path d="{O}" transform="translate({NAME_O_SHIFT} 0)" fill="{ink}"/><path d="{L}" fill="{ink}"/><path d="{I}" fill="{ink}"/>')


def svg_logo(ink: str, first_o: str) -> str:
    """The tile, half again as tall as the name's capitals, beside the name, both centred on the same line."""
    pad, gap = 64, 120
    cap = BASELINE - CAP_TOP
    tile = cap * 1.5
    middle = pad + tile / 2
    x = pad + tile + gap
    width = x + NAME_BOX[2] - NAME_BOX[0] + pad
    # The middle of the capitals is the middle of the box, 512: the name moves so that it lies on the tile's middle.
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {width:.0f} {tile + pad * 2:.0f}">'
            f'<g transform="translate({pad} {pad}) scale({tile / BOX:.4f})"><rect width="{BOX}" height="{BOX}" rx="{TILE_RADIUS}" fill="{SAGE_DEEP}"/>'
            f'{mark(CREAM, CREAM, BLUSH)}</g>'
            f'<g transform="translate({x - NAME_BOX[0]:.1f} {middle - (CAP_TOP + BASELINE) / 2:.1f})">{name_paths(ink, first_o)}</g></svg>\n')


# --- The page's inline icon and name ------------------------------------------------------------------------------

def blade_icon() -> str:
    return ('{{-- The Hooli icon, the app\'s: "Ho" in scan corners on a sage tile. Drawn by scripts/pictures.py; change it there. --}}\n'
            f'<svg viewBox="0 0 {BOX} {BOX}" aria-hidden="true" focusable="false" class="{{{{ $class ?? \'\' }}}}">'
            f'<rect width="{BOX}" height="{BOX}" rx="{TILE_RADIUS}" fill="{SAGE_DEEP}"/>{mark(CREAM, CREAM, BLUSH)}</svg>\n')


def blade_wordmark() -> str:
    x0, y0, x1, y1 = NAME_BOX
    return ('{{-- "Hooli" in the icon\'s letters, in the colour of the text around it; $o colours the first o, as the app\'s launch\n'
            '     screen does on pine. Drawn by scripts/pictures.py; change it there. --}}\n'
            f'<svg viewBox="{x0} {y0} {x1 - x0:g} {y1 - y0:g}" aria-hidden="true" focusable="false" class="{{{{ $class ?? \'\' }}}}">'
            + name_paths('currentColor', "{{ $o ?? 'currentColor' }}") + '</svg>\n')


def tiles_font():
    """Newsreader Bold, cut down to the tiles' letters: a couple of kilobytes, so the tiles never wait for it."""
    options = subset.Options()
    options.flavor = 'woff2'
    options.layout_features = ['kern']
    options.name_IDs = [0, 1, 2, 13, 14]  # keep the copyright and the licence
    font = subset.load_font(str(NEWSREADER_BOLD), options)
    subsetter = subset.Subsetter(options)
    subsetter.populate(text=TILE_LETTERS)
    subsetter.subset(font)
    subset.save_font(font, str(ROOT / 'resources/fonts/Newsreader-Bold-Tiles.woff2'), options)


# --- Pictures -----------------------------------------------------------------------------------------------------

def icon(size: int, rounded: bool = True) -> Image.Image:
    """The app's icon at `size`, its corners rounded as the app's Mark rounds them. iOS rounds its own, so the
    apple-touch copy stays square."""
    image = Image.open(APP_ICON).convert('RGBA').resize((size * SCALE, size * SCALE), Image.LANCZOS)
    if rounded:
        mask = Image.new('L', image.size, 0)
        ImageDraw.Draw(mask).rounded_rectangle((0, 0, image.width - 1, image.height - 1), radius=image.width * TILE_RADIUS / BOX, fill=255)
        image.putalpha(mask)
    return image.resize((size, size), Image.LANCZOS)


def text_font(size: int) -> ImageFont.FreeTypeFont:
    face = ImageFont.truetype(str(FIGTREE), size * SCALE)
    face.set_variation_by_axes([400])
    return face


def heading_font(size: int) -> ImageFont.FreeTypeFont:
    face = ImageFont.truetype(str(NEWSREADER), size * SCALE)
    face.set_variation_by_axes([400, 48])
    return face


def bold_font(size: float) -> ImageFont.FreeTypeFont:
    return ImageFont.truetype(str(NEWSREADER_BOLD), round(size * SCALE))


def hormone_tile(draw: ImageDraw.ImageDraw, x: float, y: float, size: float, letters: str):
    """A hormone's tile as the app draws it: sage, the first letter cream and the second blush."""
    s = SCALE
    draw.rounded_rectangle((x * s, y * s, (x + size) * s, (y + size) * s), radius=size * .26 * s, fill=SAGE_DEEP)
    face = bold_font(size * .53)
    first, second = letters
    width = face.getlength(letters)
    left = (x + size / 2) * s - width / 2
    baseline = (y + size * .7) * s
    draw.text((left, baseline), first, font=face, fill=CREAM, anchor='ls')
    draw.text((left + face.getlength(first), baseline), second, font=face, fill=BLUSH, anchor='ls')


# The share picture's words, in each of the site's languages: the home page's headline in two lines, then two lines of
# text. English is og.jpg; the others og-{locale}.jpg, as the page's layout expects.
SHARE_WORDS = {
    'en': (['See which hormones', 'your products touch.'],
           ['Scan food, cosmetics and medicines.', 'Calm answers, with their sources.']),
    'fr': (['Les hormones que', 'vos produits touchent.'],
           ['Scannez aliments, cosmétiques, médicaments.', 'Des réponses calmes et sourcées.']),
}


def share_picture(path: pathlib.Path, headline_lines: list[str], text_lines: list[str]):
    """The site's look in one picture: the words on paper, and the six hormones on the app's pine card."""
    s = SCALE
    image = Image.new('RGB', (1200 * s, 630 * s), PAPER)
    draw = ImageDraw.Draw(image)

    tile = icon(52)
    image.paste(tile.resize((52 * s, 52 * s), Image.LANCZOS), (72 * s, 62 * s), tile.resize((52 * s, 52 * s), Image.LANCZOS))
    draw.text((140 * s, 104 * s), 'Hooli', font=bold_font(44), fill=INK, anchor='ls')

    # The headline as large as fits beside the card, then the text below it.
    size = 76
    while max(heading_font(size).getlength(line) for line in headline_lines) > 620 * s:
        size -= 2
    headline = heading_font(size)
    for i, line in enumerate(headline_lines):
        draw.text((72 * s, (330 + i * size * 1.08) * s), line, font=headline, fill=INK, anchor='ls')
    for i, line in enumerate(text_lines):
        draw.text((72 * s, (500 + i * 40) * s), line, font=text_font(27), fill=INK_2, anchor='ls')

    # The card: the six hormones' tiles, two by three.
    card = (748, 64, 1136, 566)
    draw.rounded_rectangle(tuple(v * s for v in card), radius=44 * s, fill=PINE)
    side, gap = 128, 30
    left = (card[0] + card[2]) / 2 - (2 * side + gap) / 2
    top = (card[1] + card[3]) / 2 - (3 * side + 2 * gap) / 2
    for i in range(6):
        hormone_tile(draw, left + (i % 2) * (side + gap), top + (i // 2) * (side + gap), side, TILE_LETTERS[i * 2:i * 2 + 2])

    path.parent.mkdir(parents=True, exist_ok=True)
    image.resize((1200, 630), Image.LANCZOS).save(path, quality=88, optimize=True, progressive=True)


def main():
    (ROOT / 'resources/views/partials/icon-tile.blade.php').write_text(blade_icon())
    (ROOT / 'resources/views/partials/wordmark.blade.php').write_text(blade_wordmark())
    tiles_font()

    (PUBLIC / 'images').mkdir(parents=True, exist_ok=True)
    (PUBLIC / 'favicon.svg').write_text(svg_icon())
    icon(48).save(PUBLIC / 'favicon.ico', sizes=[(16, 16), (32, 32), (48, 48)])
    icon(180, rounded=False).convert('RGB').save(PUBLIC / 'apple-touch-icon.png')
    for size in (192, 512):
        icon(size).save(PUBLIC / f'images/icon-{size}.png')

    for locale, (headline_lines, text_lines) in SHARE_WORDS.items():
        share_picture(PUBLIC / ('images/og.jpg' if locale == 'en' else f'images/og-{locale}.jpg'), headline_lines, text_lines)

    LOGO.mkdir(parents=True, exist_ok=True)
    (LOGO / 'hooli-icon.svg').write_text(svg_icon())
    icon(1024).save(LOGO / 'hooli-icon-1024.png')
    icon(1024, rounded=False).convert('RGB').save(LOGO / 'hooli-icon-1024-square.png')
    (LOGO / 'hooli-ho.svg').write_text(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="187 333 650 365"><path d="{H}" fill="{SAGE_DEEP}"/><path d="{O}" fill="{SAGE_DEEP}"/></svg>\n')
    (LOGO / 'hooli-logo.svg').write_text(svg_logo(INK, INK))
    (LOGO / 'hooli-logo-on-dark.svg').write_text(svg_logo(CREAM, BLUSH))
    print('Wrote the icon, wordmark, tiles font, favicons, share pictures and logo files')


if __name__ == '__main__':
    main()
