<?php

use App\Guide;

it('speaks French at /fr', function () {
    $this->get('/fr')->assertOk()
        ->assertSee('<html lang="fr">', false)
        ->assertSee("<title>Hooli\u{a0}: le scanner hormonal pour vos produits et médicaments</title>", false)
        ->assertSeeText('Découvrez les hormones que vos produits touchent.')
        ->assertSee(asset('images/app/fr/home-794.webp'))
        ->assertSee('alt="Télécharger dans l’App Store"', false);
});

it('names in French, too, only the sources the app shows', function () {
    $this->get('/fr')->assertOk()
        ->assertSee('Les fiches de Hooli montrent leurs sources')
        ->assertSee('Les fiches de Hooli citent leurs sources')
        ->assertDontSee('Chaque réponse')
        ->assertSee('Comité scientifique pour la sécurité des consommateurs')
        ->assertDontSee('ECHA')
        ->assertDontSee('Agence européenne des produits chimiques');
});

it('links every page to its translations, and calls English the default', function () {
    $html = $this->get('/fr/guides')->getContent();

    expect($html)->toContain('<link rel="canonical" href="'.url('/fr/guides').'">')
        ->toContain('<link rel="alternate" hreflang="en" href="'.url('/guides').'">')
        ->toContain('<link rel="alternate" hreflang="fr" href="'.url('/fr/guides').'">')
        ->toContain('<link rel="alternate" hreflang="x-default" href="'.url('/guides').'">')
        ->toContain('<meta property="og:locale" content="fr_FR">')
        ->toContain('<meta property="og:image" content="'.asset('images/og-fr.jpg').'">');
    expect(public_path('images/og-fr.jpg'))->toBeFile();
});

it('has every word of every page in French', function () {
    $missing = [];
    app('translator')->handleMissingKeysUsing(function (string $key, array $replace, ?string $locale) use (&$missing) {
        // English needs no file: its words are the keys.
        if ($locale !== 'en') {
            $missing[] = "$locale: $key";
        }
    });

    foreach (['fr', 'en'] as $locale) {
        $this->get(localized_route('home', locale: $locale))->assertOk();
        $this->get(localized_route('guides', locale: $locale))->assertOk();
        Guide::all($locale)->each(fn (Guide $guide) => $this->get($guide->url())->assertOk());
    }

    expect(array_unique($missing))->toBe([]);
});
