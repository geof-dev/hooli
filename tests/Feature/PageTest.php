<?php

use Illuminate\Support\Str;

it('shows the new home page, section by section', function () {
    config(['hooli.topics_path' => base_path('tests/fixtures/topics'), 'hooli.show_drafts' => false,
        'hooli.topics' => ['ingredients' => ['parabens'], 'medicines' => [], 'conditions' => []]]);
    $this->get('/')->assertOk()
        ->assertSee('See which hormones your products touch.')
        ->assertSee('Scan anything. Get a calm, clear answer.')
        ->assertSee('Your hormones, one by one')
        ->assertSee('Look anything up, in plain words')
        ->assertSee('Why I built Hooli')
        ->assertSee('Questions and answers')
        ->assertSee(asset('images/app/en/home-794.webp'));
});

it('links to Hooli\'s accounts in the footer, and tells search engines they are its own', function () {
    config(['hooli.socials' => ['facebook' => null, 'instagram' => 'https://www.instagram.com/hooli_app/', 'youtube' => 'https://www.youtube.com/@hooli_app', 'tiktok' => 'https://www.tiktok.com/@hooli.app']]);
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('href="https://www.instagram.com/hooli_app/"')
        ->toContain('aria-label="Hooli on YouTube"')
        ->toContain('href="https://www.tiktok.com/@hooli.app"')
        ->toContain('aria-label="Hooli on TikTok"')
        ->not->toContain('aria-label="Hooli on Facebook"')
        ->toContain('"sameAs":["https://www.instagram.com/hooli_app/","https://www.youtube.com/@hooli_app","https://www.tiktok.com/@hooli.app"]');

    config(['hooli.socials.facebook' => 'https://www.facebook.com/hooli']);
    $this->get('/fr/guides')->assertSee('href="https://www.facebook.com/hooli"', false)->assertSee('aria-label="Hooli sur Facebook"', false);
});

it('describes the app to search engines, without a rating', function () {
    $html = $this->get('/')->getContent();
    expect($html)->toContain('"@type":"MobileApplication"')
        ->toContain('https://apps.apple.com/us/app/hooli-hormone-scanner/id6828442716')
        ->not->toContain('aggregateRating');
});

it('has a way to the app on every page, even without JavaScript', function () {
    foreach (['/', '/guides', '/privacy', '/fr'] as $page) {
        $this->get($page)->assertSee('href="#get-the-app"', false)->assertSee('id="get-the-app"', false);
    }
});

// The tests of the home's hub read the test topics (tests/fixtures/topics): parabens live, phthalates a draft, androcur
// live, no condition written, and the meningioma pill list (live) only when added to the config.
it('links the hub only to visible pages', function () {
    config(['hooli.topics_path' => base_path('tests/fixtures/topics'), 'hooli.show_drafts' => false,
        'hooli.topics' => ['ingredients' => ['parabens', 'phthalates'], 'medicines' => ['androcur'], 'conditions' => []]]);
    $this->get('/')->assertSee('href="'.url('/ingredients/parabens').'"', false)->assertDontSee('/ingredients/phthalates');
});

it('gives the store button both stores, for app.js to pick the phone\'s own', function () {
    $this->get('/guides')->assertSee('<a href="#get-the-app" data-get-app data-ios="https://apps.apple.com/us/app/hooli-hormone-scanner/id6828442716" data-android="https://play.google.com/store/apps/details?id=dev.independence.hooli"', false);
});

it('leaves a hub with no visible page out of the header, the home and the footer', function () {
    config(['hooli.topics_path' => base_path('tests/fixtures/topics'), 'hooli.show_drafts' => false,
        'hooli.topics' => ['ingredients' => ['parabens', 'phthalates'], 'medicines' => ['androcur'], 'conditions' => []]]);
    $html = $this->get('/')->assertOk()
        ->assertSee('href="'.url('/medicines/androcur').'"', false)
        ->getContent();

    // Ingredients and medicines each have a page out; conditions have none.
    expect(substr_count($html, 'href="'.url('/ingredients').'"'))->toBeGreaterThanOrEqual(3)     // header, hub column, footer
        ->and(substr_count($html, 'href="'.url('/medicines').'"'))->toBeGreaterThanOrEqual(3)
        ->and($html)->not->toContain('href="'.url('/conditions').'"');

    // With no page out at all, no hub is linked, and the search box has nothing to look through.
    config(['hooli.topics' => ['ingredients' => [], 'medicines' => [], 'conditions' => []]]);
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->not->toContain('href="'.url('/ingredients').'"')->not->toContain('data-topic-search');
});

it('leads to the pill list and the ingredients list once they are out, and to the guides until then', function () {
    $topics = fn (array $medicines, array $ingredients = ['parabens', 'phthalates']) => config(['hooli.topics_path' => base_path('tests/fixtures/topics'), 'hooli.show_drafts' => false,
        'hooli.topics' => ['ingredients' => $ingredients, 'medicines' => $medicines, 'conditions' => []]]);

    // Nothing out (phthalates is a draft): the guides.
    $topics([], ['phthalates']);
    $this->get('/')->assertSee('Guides for the bigger questions');

    // The ingredients list is out, the pill list isn't: the one, and the guides.
    $topics(['androcur']);
    $this->get('/')->assertSee('Endocrine disruptors list: every ingredient Hooli checks')
        ->assertDontSee('Pills and progestins linked to meningioma: the list')
        ->assertSee('Guides for the bigger questions');

    // Both out: the two, in place of the guides.
    $topics(['androcur', 'meningioma-pill-list']);
    $this->get('/')->assertSee('Endocrine disruptors list: every ingredient Hooli checks')
        ->assertSee('Pills and progestins linked to meningioma: the list')
        ->assertSee('href="'.url('/medicines/meningioma-pill-list').'"', false)
        ->assertDontSee('Guides for the bigger questions');
});

it('speaks of looking anything up only where there is something to look through', function () {
    config(['hooli.topics' => ['ingredients' => [], 'medicines' => [], 'conditions' => []]]);
    $this->get('/')->assertOk()->assertDontSee('Look anything up')->assertDontSee('What Hooli knows about ingredients, medicines and conditions');

    // The guides take the section's heading, and name the section.
    expect($this->get('/')->getContent())->toMatch('/<h2 id="look-title"[^>]*>Guides for the bigger questions<\/h2>/')
        ->not->toMatch('/<h3[^>]*>Guides for the bigger questions/');

    config(['hooli.topics_path' => base_path('tests/fixtures/topics'), 'hooli.show_drafts' => false,
        'hooli.topics' => ['ingredients' => ['parabens'], 'medicines' => [], 'conditions' => []]]);
    expect($this->get('/')->getContent())->toMatch('/<h2 id="look-title"[^>]*>Look anything up, in plain words<\/h2>/')
        ->toMatch('/<h3[^>]*>Guides for the bigger questions<\/h3>/');
});

it('gives each search box of a page its own id', function () {
    config(['hooli.topics_path' => base_path('tests/fixtures/topics'), 'hooli.show_drafts' => false,
        'hooli.topics' => ['ingredients' => ['parabens', 'phthalates'], 'medicines' => ['androcur'], 'conditions' => []]]);
    $this->get('/')->assertSee('aria-controls="home-search-results"', false)->assertSee('id="home-search-results"', false)
        ->assertDontSee('id="topic-search-results"', false);
    $this->get('/ingredients')->assertSee('aria-controls="hub-search-results"', false)->assertSee('id="hub-search-results"', false);
});

it('names as its sources only those the app shows, and claims them for Hooli\'s own notes alone', function () {
    $this->get('/')->assertOk()
        ->assertSee('Hooli’s own notes show their sources: EU law, SCCS, EFSA, EMA, WHO.')
        ->assertSee('Hooli’s notes name their sources, so you can check them or take them to your doctor.')
        // The notes the app's AI writes have none.
        ->assertDontSee('Every answer')->assertDontSee('every answer')
        ->assertSee('Scientific Committee on Consumer Safety')
        ->assertDontSee('ECHA')
        ->assertDontSee('European Chemicals Agency');
});

it('answers today\'s questions, without a price or a language still to come', function () {
    $this->get('/')->assertSee('Is my data private?')
        ->assertDontSee('Is Hooli free?')
        ->assertDontSee('to follow')
        ->assertDontSee('1 sec');
});

it('keeps the home\'s title short enough for search results, in every language', function () {
    foreach (array_keys(config('hooli.locales')) as $locale) {
        preg_match('/<title>(.*)<\/title>/', $this->get(localized_route('home', locale: $locale))->getContent(), $title);
        expect(mb_strlen(html_entity_decode($title[1])))->toBeLessThanOrEqual(60);
    }
});

it('tags each scan with one of the app\'s three levels', function () {
    $scans = Str::betweenFirst($this->get('/')->getContent(), 'aria-labelledby="scans-title"', '</section>');
    preg_match_all('/<span class="tag tag-(\w+)">([^<]+)<\/span>/', $scans, $tags, PREG_SET_ORDER);

    expect(array_map(fn (array $tag) => [$tag[1], $tag[2]], $tags))->toBe([
        ['swap', 'Better to swap'], ['know', 'Worth knowing'], ['fine', 'No concern'],
    ]);
    expect($scans)->toContain('Medicine check');
});

it('scores no medicine, on the home or in what it says of the picture, since the app doesn\'t', function () {
    foreach (['/' => 'Hooli’s check of levothyroxine: how to take it', '/fr' => "La fiche de Hooli sur la lévothyroxine\u{a0}: comment la prendre"] as $page => $alt) {
        $scans = Str::betweenFirst($this->get($page)->getContent(), 'aria-labelledby="scans-title"', '</section>');
        preg_match_all('/<span class="font-display[^"]*">([^<]*)<\/span>/', $scans, $scores);

        expect($scores[1])->toBe(['40', '68', '100'])->and($scans)->toContain($alt);
    }
});

it('carries the required disclaimer, word for word', function () {
    $this->get('/')->assertSeeText('Hooli provides information, not medical advice. It does not replace diagnosis or treatment by a health professional. Always talk to your doctor before changing a medication.');
});

it('sets no cookies', function () {
    $this->get('/')->assertOk()->assertHeaderMissing('Set-Cookie');
});

it('describes itself to search engines and link previews', function () {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('<title>Hooli: the hormone scanner for products and medicines</title>')
        ->toContain('<meta name="description" content="Hooli scans the labels of your food, cosmetics, household products and medicines, shows which hormones they may affect, and where its notes come from.">')
        ->toContain('<link rel="canonical" href="'.url('/').'">')
        ->toContain('<meta property="og:image" content="'.asset('images/og.jpg').'">')
        ->toContain('"@type":"FAQPage"')
        ->toContain('"name":"Is Hooli medical advice?"');
    expect(public_path('images/og.jpg'))->toBeFile()
        ->and(public_path('favicon.svg'))->toBeFile()
        ->and(public_path('apple-touch-icon.png'))->toBeFile();
});

it('gives each icon a new address when the icon changes, so browsers drop the old one', function () {
    $html = $this->get('/')->getContent();

    foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png'] as $file) {
        expect($html)->toContain('href="/'.$file.'?v='.substr(md5_file(public_path($file)), 0, 8).'"');
    }
});

it('has no waitlist anymore', function () {
    $this->get('/')->assertOk()->assertDontSee('<form', false)->assertDontSee('waitlist');
    $this->post('/waitlist', ['email' => 'kadri@example.ee'])->assertNotFound();
});

it('links to Google Play and the App Store', function () {
    $this->get('/')->assertOk()
        ->assertSee('<a href="https://play.google.com/store/apps/details?id=dev.independence.hooli"', false)
        ->assertSee('alt="Get it on Google Play"', false)
        ->assertSee('<a href="https://apps.apple.com/us/app/hooli-hormone-scanner/id6828442716"', false)
        ->assertSee('alt="Download on the App Store"', false)
        ->assertDontSee('Coming soon');
    $this->get('/fr')->assertSee(asset('images/badges/google-play-fr.png'));

    foreach (['en', 'fr'] as $locale) {
        expect(public_path("images/badges/google-play-$locale.png"))->toBeFile();
    }
    expect(public_path('images/badges/app-store.svg'))->toBeFile();
});
