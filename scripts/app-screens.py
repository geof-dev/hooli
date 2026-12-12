"""The app's screens, for the home page, in each of the site's languages.

Usage: python3 scripts/app-screens.py   (run from the site root; needs Pillow)

Takes six real screens from the app's App Store set (marketing/appstore-1.0.2/raw/{en,fr}: the app in that language)
and writes each as WebP, at 794 px wide for sharp screens and 397 px for the rest, in public/images/app/{locale}/:
  home       the home: 6 of 11 products clear, 5 to check, and the six hormones
  perfume    a floral eau de parfum, 40, better to swap
  hormones   the Hormones tab
  cereal     a honey breakfast cereal, 68, worth knowing, with advice for PCOS
  swaps      the same cereal's better swaps, at 100
  medicine   levothyroxine: how to take it, and questions for the next appointment
"""
import pathlib

from PIL import Image

RAW = pathlib.Path.home() / 'MobileApps/hooli/marketing/appstore-1.0.2/raw'
OUT = pathlib.Path('public/images/app')
LOCALES = ('en', 'fr')
SCREENS = {
    'home': '0-home.png',
    'perfume': '1-scan.png',
    'hormones': '2-hormones.png',
    'cereal': '3-foryou.png',
    'swaps': '4-swaps.png',
    'medicine': '5-medicine.png',
}
WIDTHS = (794, 397)


def main():
    for locale in LOCALES:
        (OUT / locale).mkdir(parents=True, exist_ok=True)
        for name, source in SCREENS.items():
            screen = Image.open(RAW / locale / source).convert('RGB')
            for width in WIDTHS:
                height = round(screen.height * width / screen.width)
                screen.resize((width, height), Image.LANCZOS).save(OUT / locale / f'{name}-{width}.webp', quality=82, method=6)
    print(f'Wrote {len(LOCALES) * len(SCREENS) * len(WIDTHS)} screens to {OUT}')


if __name__ == '__main__':
    main()
