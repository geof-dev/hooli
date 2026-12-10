<?php

// The pages read test topics (tests/fixtures/topics): parabens is live in English and French, phthalates a draft in
// English but live in French, androcur live in English only. The meningioma pill list, live in English, is read only by
// the tests that add it to the config, as are progestin-trio (three medicines, the facts card after the text),
// thyroid-mix (a medicine and two ingredients, after it too) and progestin-pair (two medicines, before it).

// The facts card of a page's HTML, so what it says isn't confused with the rest of the page.
function factsCard(string $html): string
{
    preg_match('/<section[^>]*aria-labelledby="facts-title".*?<\/section>/s', $html, $card);

    return $card[0] ?? '';
}

// Whether a text holds each of these, one after the other.
function inOrder(string $text, array $parts): bool
{
    $from = 0;
    foreach ($parts as $part) {
        $at = strpos($text, $part, $from);
        if ($at === false) {
            return false;
        }
        $from = $at + strlen($part);
    }

    return true;
}

beforeEach(function () {
    config([
        'hooli.topics_path' => base_path('tests/fixtures/topics'),
        'hooli.topics' => ['ingredients' => ['parabens', 'phthalates'], 'medicines' => ['androcur'], 'conditions' => []],
    ]);
});

it('shows a live topic with its facts, its FAQ and what search engines read', function () {
    $html = $this->get('/ingredients/parabens')->assertOk()->assertHeaderMissing('Set-Cookie')
        ->assertSee('Better to swap')->assertSee('Worth knowing')          // banned-parabens, propylparaben
        ->assertSee('Commission Regulation (EU) No 1004/2014')
        ->assertSeeText('Hooli provides information, not medical advice.')
        ->getContent();
    expect($html)->toContain('"@type":"Article"')->toContain('"@type":"BreadcrumbList"')->toContain('"@type":"FAQPage"')
        ->toContain('<link rel="canonical" href="'.url('/ingredients/parabens').'">')
        ->toContain('<link rel="alternate" hreflang="fr" href="'.url('/fr/ingredients/parabenes').'">')
        ->not->toContain('reviewedBy')
        ->not->toContain('name="robots"');
});

it('hides a draft from everyone, and shows it, marked, where drafts are shown', function () {
    config(['hooli.show_drafts' => false]);
    $this->get('/ingredients/phthalates')->assertNotFound();
    config(['hooli.show_drafts' => true]);
    $this->get('/ingredients/phthalates')->assertOk()->assertSee('Draft')->assertSee('<meta name="robots" content="noindex">', false);
});

it('shows drafts only where HOOLI_SHOW_DRAFTS says so, and not for being on a local machine', function () {
    // The config as a server with these settings reads it.
    $showDrafts = function (array $settings): bool {
        [$server, $env, $variable] = [$_SERVER, $_ENV, getenv('HOOLI_SHOW_DRAFTS')];
        unset($_SERVER['HOOLI_SHOW_DRAFTS'], $_ENV['HOOLI_SHOW_DRAFTS']);
        putenv('HOOLI_SHOW_DRAFTS');
        $_SERVER = $settings + $_SERVER;
        try {
            return (require config_path('hooli.php'))['show_drafts'];
        } finally {
            [$_SERVER, $_ENV] = [$server, $env];
            putenv($variable === false ? 'HOOLI_SHOW_DRAFTS' : "HOOLI_SHOW_DRAFTS=$variable");
        }
    };

    // The .env.example says APP_ENV=local: a server set up from it must not publish pages nobody has checked.
    expect($showDrafts(['APP_ENV' => 'local']))->toBeFalse()
        ->and($showDrafts(['APP_ENV' => 'local', 'HOOLI_SHOW_DRAFTS' => 'false']))->toBeFalse()
        ->and($showDrafts(['APP_ENV' => 'production', 'HOOLI_SHOW_DRAFTS' => 'true']))->toBeTrue();
});

it('names only the translations that are live', function () {
    config(['hooli.show_drafts' => false]);
    $html = $this->get('/medicines/androcur')->assertOk()->getContent();
    expect($html)->not->toContain('hreflang="fr"');
    $this->get('/fr/medicaments/androcur')->assertNotFound();
});

it('shows French facts in French, and the kb\'s level and sources', function () {
    $this->get('/fr/ingredients/parabenes')->assertOk()
        ->assertSee('Mieux vaut remplacer')->assertSee('Bon à savoir')
        ->assertSee('Commission Regulation (EU) No 1004/2014');
});

it('answers a slug that is not a topic with a 404', function () {
    $this->get('/ingredients/nothing-here')->assertNotFound();
    $this->get('/ingredients/parabenes')->assertNotFound();
});

it('makes the only live translation of a page the default for search engines', function () {
    config(['hooli.show_drafts' => false]);
    $html = $this->get('/fr/ingredients/phtalates')->assertOk()->getContent();
    expect($html)->toContain('<link rel="alternate" hreflang="x-default" href="'.url('/fr/ingredients/phtalates').'">')
        ->not->toContain('hreflang="en"')
        ->not->toContain('og:locale:alternate');
});

it('links related pages, and pages named in the text, only once they are live', function () {
    config(['hooli.show_drafts' => false]);
    $this->get('/ingredients/parabens')->assertDontSee('href="'.url('/ingredients/phthalates').'"', false)
        ->assertDontSee('href="/ingredients/phthalates"', false)->assertSee('next to phthalates in the same products', false);
    $this->get('/fr/ingredients/parabenes')->assertSee('href="'.url('/fr/ingredients/phtalates').'"', false);
    config(['hooli.show_drafts' => true]);
    $this->get('/ingredients/parabens')->assertSee('href="'.url('/ingredients/phthalates').'"', false)
        ->assertSee('next to <a href="/ingredients/phthalates">phthalates</a> in the same products', false);
});

it('shows a medicine\'s questions for the doctor, and who checked the page, and when, when someone did', function () {
    $html = $this->get('/medicines/androcur')->assertOk()
        ->assertSee('Progestin')->assertSee('Talk to your doctor')
        ->assertSee('Should I have a brain MRI, now or later?')
        ->assertSee('European Medicines Agency, restrictions in use of cyproterone due to meningioma risk (2020)')
        ->assertSee('on your own')
        ->assertSee('Reviewed by Dr Jane Doe, Gynaecologist')
        ->getContent();
    // The day of the check, not the day the page was last updated (2026-12-09).
    expect($html)->toContain('"@type":"WebPage","url":"'.url('/medicines/androcur').'","reviewedBy":{"@type":"Person","name":"Dr Jane Doe","jobTitle":"Gynaecologist"},"lastReviewed":"2026-12-01"}')
        ->not->toContain('"@type":"FAQPage"');

    // A check with no date claims none.
    config(['hooli.topics.medicines' => ['androcur', 'meningioma-pill-list']]);
    expect($this->get('/medicines/meningioma-pill-list')->assertOk()->getContent())
        ->toContain('"@type":"WebPage","url":"'.url('/medicines/meningioma-pill-list').'","reviewedBy":{"@type":"Person","name":"Dr Jane Doe","jobTitle":"Gynaecologist"}}')
        ->not->toContain('lastReviewed');
});

it('names each ingredient or medicine of the facts card, or the page itself when it has one', function () {
    expect(factsCard($this->get('/ingredients/parabens')->getContent()))
        ->toContain('>Propylparaben</h3>')->toContain('>Banned parabens</h3>');
    expect(factsCard($this->get('/fr/ingredients/parabenes')->getContent()))
        ->toContain('>Propylparabène</h3>')->toContain('>Parabènes interdits</h3>');
    expect(factsCard($this->get('/medicines/androcur')->getContent()))->toContain('>Androcur</h3>');
});

it('has every word of a topic page in French', function () {
    $missing = [];
    app('translator')->handleMissingKeysUsing(function (string $key, array $replace, ?string $locale) use (&$missing) {
        if ($locale !== 'en') {
            $missing[] = "$locale: $key";
        }
    });

    $this->get('/fr/ingredients/parabenes')->assertOk();
    $this->get('/fr/ingredients/phtalates')->assertOk();

    expect(array_unique($missing))->toBe([]);
});

it('shows the facts card after the text when it holds more than two items, and once the questions its medicines share', function () {
    config(['hooli.topics.medicines' => ['androcur', 'progestin-trio']]);
    $html = $this->get('/medicines/progestin-trio')->assertOk()->getContent();
    $card = factsCard($html);

    // After the text and before the FAQ, which comes after the text in any case.
    expect(inOrder($html, ['class="prose"', 'id="facts-title"', 'id="faq-title"']))->toBeTrue();

    // Each medicine keeps its label, tag, family and sources. Its own questions and the shared ones go by two names.
    expect($card)->toContain('>Cyproterone acetate</h3>')->toContain('>Nomegestrol acetate</h3>')->toContain('>Dienogest</h3>')
        ->and(substr_count($card, 'Talk to your doctor'))->toBe(2)->and(substr_count($card, 'Good to know'))->toBe(1)
        ->and(substr_count($card, '>Progestin</span>'))->toBe(3)
        ->and(substr_count($card, '>Sources</p>'))->toBe(3)
        ->and(substr_count($card, 'Questions for your next appointment'))->toBe(1)
        ->and(substr_count($card, 'Questions for several of these medicines'))->toBe(1);

    // Dienogest's two questions stay under it. The four that cyproterone and nomegestrol share come once, in the order
    // first met, after the last medicine and before the line on not stopping one.
    $own = ['How long should I take it?', 'What should I do if my mood drops?'];
    $shared = ['Is this still the right treatment for me, at this dose?', 'Could a lower dose, a shorter course or another option work as well?',
        'Should I have a brain MRI, now or later?', 'Which symptoms should make me call you before my next appointment?'];
    foreach ([...$own, ...$shared] as $question) {
        expect(substr_count($card, $question))->toBe(1, $question);
    }
    expect(inOrder($card, ['>Dienogest</h3>', 'Questions for your next appointment', ...$own, '>Sources</p>',
        'Questions for several of these medicines', ...$shared, 'on your own']))->toBeTrue();
});

it('keeps under its medicine, in a long facts card, the questions only that one has', function () {
    config(['hooli.topics.medicines' => ['androcur', 'thyroid-mix']]);
    $html = $this->get('/medicines/thyroid-mix')->assertOk()->getContent();
    $card = factsCard($html);

    expect(inOrder($html, ['class="prose"', 'id="facts-title"']))->toBeTrue()
        ->and(substr_count($card, 'Questions for your next appointment'))->toBe(1)
        ->and($card)->not->toContain('Questions for several of these medicines')
        ->and(inOrder($card, ['>Levothyroxine</h3>', 'Questions for your next appointment', 'How often should I check my TSH?',
            'Should my dose change if I get pregnant?', 'Are my supplements spaced well enough from my tablet?', '>Triclosan</h3>', '>Biotin</h3>']))->toBeTrue();
});

it('lists the facts card among the sections of the page when it comes after the text', function () {
    config(['hooli.topics.medicines' => ['androcur', 'progestin-trio']]);

    // The list comes twice, folded on phones and beside the text on wide screens.
    expect(substr_count($this->get('/medicines/progestin-trio')->getContent(), 'href="#facts-title"'))->toBe(2)
        ->and(substr_count($this->get('/medicines/androcur')->getContent(), 'href="#facts-title"'))->toBe(0);
});

it('keeps the facts card before the text when it holds one or two items, each with its own questions', function () {
    config(['hooli.topics.medicines' => ['androcur', 'progestin-pair']]);
    config(['hooli.topics.ingredients' => ['parabens', 'phthalates']]);

    foreach (['/medicines/androcur', '/medicines/progestin-pair', '/ingredients/parabens'] as $path) {
        expect(inOrder($this->get($path)->assertOk()->getContent(), ['id="facts-title"', 'class="prose"']))->toBeTrue($path);
    }

    $card = factsCard($this->get('/medicines/progestin-pair')->getContent());
    expect(substr_count($card, 'Questions for your next appointment'))->toBe(2)
        ->and(substr_count($card, 'Should I have a brain MRI, now or later?'))->toBe(2);
});
