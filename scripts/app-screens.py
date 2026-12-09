"""The app's screens, for the home page.

Usage: python3 scripts/app-screens.py   (run from the site root; needs Pillow)

Takes four real screens from the app's marketing folder and writes each as WebP, at 794 px wide for sharp screens and
397 px for the rest, in public/images/app/:
  home       the home, scored 85
  sun        a sun cream, 40, better to swap
  chocolate  a milk chocolate, 68, worth knowing
  ibuprofen  ibuprofen 400 mg, 100, no concern
"""
import pathlib

from PIL import Image

MARKETING = pathlib.Path.home() / 'MobileApps/hooli/marketing'
OUT = pathlib.Path('public/images/app')
SCREENS = {
    'home': 'ig-01-its-just/img/screen1.png',
    'sun': 'ig-01-its-just/img/screen2.png',
    'chocolate': 'yt-03-the-pill/art/screen3.png',
    'ibuprofen': 'yt-03-the-pill/art/screen4.png',
}
WIDTHS = (794, 397)


def main():
    OUT.mkdir(parents=True, exist_ok=True)
    for name, source in SCREENS.items():
        screen = Image.open(MARKETING / source).convert('RGB')
        for width in WIDTHS:
            height = round(screen.height * width / screen.width)
            screen.resize((width, height), Image.LANCZOS).save(OUT / f'{name}-{width}.webp', quality=82, method=6)
    print(f'Wrote {len(SCREENS) * len(WIDTHS)} screens to {OUT}')


if __name__ == '__main__':
    main()
