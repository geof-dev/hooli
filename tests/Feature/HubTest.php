<?php

use App\Guide;
use App\Links;
use App\Topic;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

// The hubs read test topics (tests/fixtures/topics) and their hub files: parabens is live in English and French,
// phthalates a draft in English but live in French, androcur live in English only, and no condition is written. The
// meningioma pill list, live in English, is read only by the tests that add it to the config.
beforeEach(function () {
    config([
        'hooli.topics_path' => base_path('tests/fixtures/topics'),
        'hooli.topics' => ['ingredients' => ['parabens', 'phthalates'], 'medicines' => ['androcur'], 'conditions' => []],
    ]);
});

it('lists the visible topics of a hub, with their tags, and leaves drafts out', function () {
    config(['hooli.show_drafts' => false]);
    $this->get('/ingredients')->assertOk()->assertSee('/ingredients/parabens')->assertDontSee('/ingredients/phthalates');
    $this->get('/conditions')->assertNotFound();      // no visible topic
});

it('makes a link to a draft plain text', function () {
    config(['hooli.show_drafts' => false]);
    $this->get('/ingredients/parabens')->assertOk()->assertDontSee('href="/ingredients/phthalates"', false);
    expect(Links::withoutDrafts('<p><a href="/ingredients/phthalates">phthalates</a> and <a href="/privacy">privacy</a></p>'))
        ->toBe('<p>phthalates and <a href="/privacy">privacy</a></p>');
});

it('finds a page by any of its names, accents and capitals aside', function () {
    $entry = collect(Topic::searchIndex('fr'))->firstWhere('url', url('/fr/ingredients/parabenes'));
    expect($entry['terms'])->toContain('propylparaben')->toContain('parabene');
});

it('lists every visible page and no draft in the sitemap, with its date', function () {
    config(['hooli.show_drafts' => false]);
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($xml)->toContain('<loc>'.url('/ingredients/parabens').'</loc>')
        ->toContain('<loc>'.url('/fr/ingredients/parabenes').'</loc>')
        ->toContain('<loc>'.url('/ingredients').'</loc>')
        ->toContain('<lastmod>')
        ->not->toContain('/ingredients/phthalates')->not->toContain('/conditions<');
});

it('keeps the progestins guide until the pill list is live, then sends it there', function () {
    config(['hooli.show_drafts' => false]);
    $this->get('/guides/progestins-meningioma')->assertOk();
    // A live fixture tests/fixtures/topics/en/medicines/meningioma-pill-list.md, loaded by adding it to config:
    config(['hooli.topics.medicines' => ['androcur', 'meningioma-pill-list']]);
    $this->get('/guides/progestins-meningioma')->assertStatus(301)->assertRedirect('/medicines/meningioma-pill-list');
    $this->get('/guides')->assertDontSee('/guides/progestins-meningioma');
});

it('shows a hub in the calm magazine style: its words, a search box for JavaScript, and a row per page', function () {
    config(['hooli.show_drafts' => false]);
    $html = $this->get('/ingredients')->assertOk()->assertHeaderMissing('Set-Cookie')
        ->assertSee('<h1 id="hub-title" class="max-w-[16em] text-[clamp(38px,5.2vw,64px)] leading-[1.04]">Endocrine disruptors list: every ingredient Hooli checks</h1>', false)
        ->assertSee('<title>Endocrine disruptors list: ingredients to know | Hooli</title>', false)
        ->assertSee('Each page says what an ingredient is')
        ->assertSee('Worth knowing')                                                   // parabens' level
        ->assertSee('Parabens: what they are, and where they hide')
        ->getContent();

    expect($html)->toMatch('/<input type="search"[^>]* hidden data-topic-search/')
        ->toContain('<script type="application/json" data-topic-index>')
        ->toContain('"@type":"CollectionPage"')->toContain('"@type":"BreadcrumbList"')
        ->toContain('<link rel="canonical" href="'.url('/ingredients').'">')
        ->toContain('<link rel="alternate" hreflang="fr" href="'.url('/fr/ingredients').'">')
        ->not->toContain('name="robots"');
    // The disclaimer is the page's own, not only the footer's.
    expect(Str::between($html, '<main id="main">', '</main>'))->toContain('Hooli provides information, not medical advice.');
});

it('opens a hub in the languages it has a page in, and nowhere else', function () {
    config(['hooli.show_drafts' => false]);
    $html = $this->get('/medicines')->assertOk()->assertSee('Androcur')->getContent();
    expect($html)->not->toContain('hreflang="fr"');
    $this->get('/fr/medicaments')->assertNotFound();
    $this->get('/fr/ingredients')->assertOk()->assertSee('Phtalates')->assertSee('Mieux vaut remplacer');
    $this->get('/fr/sante')->assertNotFound();

    config(['hooli.show_drafts' => true]);
    $this->get('/ingredients')->assertSee('href="'.url('/ingredients/phthalates').'"', false);
});

it('searches every visible page of the language, by its names and aliases, and never prints the app\'s names', function () {
    config(['hooli.show_drafts' => false, 'hooli.topics.medicines' => ['androcur', 'meningioma-pill-list']]);
    $index = collect(Topic::searchIndex('en'));

    expect($index->pluck('url')->all())->toBe([url('/ingredients/parabens'), url('/medicines/androcur'), url('/medicines/meningioma-pill-list')]);
    expect($index->firstWhere('url', url('/medicines/androcur')))
        ->toMatchArray(['title' => 'Androcur (cyproterone) and meningioma: what to know, what to ask', 'short' => 'Androcur', 'kind' => 'medicines'])
        ->and($index->firstWhere('url', url('/medicines/androcur'))['terms'])
        ->toContain('cyproterone acetate')->toContain('tsuproteroon')->not->toMatch('/[A-Z]|[^\x00-\x7F]/');
    expect($index->firstWhere('short', 'Meningioma pill list')['terms'])->toContain('depo-provera');

    // The app's names (some Estonian or Russian) are for the search alone: the page shows none of them.
    $html = $this->get('/medicines')->assertOk()->getContent();
    expect(preg_replace('/<script\b.*?<\/script>/s', '', $html))->not->toContain('tsüproteroon')->not->toContain('tsuproteroon');
    expect($html)->toContain('tsuproteroon');
});

it('leaves no link to a page that isn\'t out, in any language, and keeps every other link', function () {
    config(['hooli.show_drafts' => false]);

    expect(Links::withoutDrafts('<a href="/conditions">conditions</a>, <a href="/fr/medicaments">médicaments</a>'))
        ->toBe('conditions, médicaments');
    expect(Links::withoutDrafts('<a href="/ingredients/nothing-here"><em>nothing</em></a>'))->toBe('<em>nothing</em>');
    $kept = '<a href="/ingredients">list</a> <a href="/ingredients/parabens#faq">parabens</a> <a href="/fr/ingredients/phtalates">phtalates</a> <a href="/guides/endocrine-disruptors">guide</a> <a href="https://example.org/ingredients/phthalates">elsewhere</a>';
    expect(Links::withoutDrafts($kept))->toBe($kept);
    expect(Links::withoutDrafts('<a title="A draft" href="/ingredients/phthalates?ref=x">phthalates</a>'))->toBe('phthalates');
});

it('makes a guide\'s link to a draft plain text too', function () {
    config(['hooli.show_drafts' => false]);
    $guide = new Guide(
        key: 'endocrine-disruptors', locale: 'en', slug: 'endocrine-disruptors', title: 'A guide', seoTitle: 'A guide',
        short: 'A guide', description: 'A guide.', points: ['A point.'], published: Carbon::parse('2026-12-09'), updated: Carbon::parse('2026-12-09'),
        html: '<p>See <a href="/ingredients/phthalates">phthalates</a> and <a href="/ingredients/parabens">parabens</a>.</p>',
        contents: [], minutes: 1,
    );

    $html = view('guides.show', ['guide' => $guide, 'alternates' => ['en' => $guide->url()]])->render();

    expect($html)->toContain('See phthalates and <a href="/ingredients/parabens">parabens</a>.');
});

it('sends a replaced guide to its topic in each language the topic is out in, and keeps it in the others', function () {
    config(['hooli.show_drafts' => false, 'hooli.topics.medicines' => ['androcur', 'meningioma-pill-list']]);

    // The pill list is live in English only: the French guide stays, on its own.
    $html = $this->get('/fr/guides/progestatifs-meningiome')->assertOk()->getContent();
    expect($html)->not->toContain('hreflang="en"');
    expect(Guide::all('fr')->pluck('key'))->toContain('progestins-meningioma');
    expect(Guide::all('en')->pluck('key'))->not->toContain('progestins-meningioma');
    expect($this->get('/sitemap.xml')->getContent())->toContain('<loc>'.url('/fr/guides/progestatifs-meningiome').'</loc>')
        ->not->toContain(url('/guides/progestins-meningioma'));
    $this->get('/et/juhendid/progestiinid-meningeoom')->assertStatus(301)->assertRedirect('/medicines/meningioma-pill-list');

    // Phthalates: live in French, and a draft in English, where another ingredient is out. The English guide stays all
    // the same: the list of ingredients would say nothing of its subject.
    config(['hooli.replaced_guides' => ['progestins-meningioma' => 'ingredients/phthalates']]);
    $this->get('/fr/guides/progestatifs-meningiome')->assertStatus(301)->assertRedirect('/fr/ingredients/phtalates');
    $this->get('/ingredients')->assertOk();
    $this->get('/guides/progestins-meningioma')->assertOk()->assertDontSee('hreflang="fr"', false);
    expect(Guide::all('en')->pluck('key'))->toContain('progestins-meningioma');
    $this->get('/et/juhendid/progestiinid-meningeoom')->assertStatus(301)->assertRedirect('/guides/progestins-meningioma');
});

it('leads a link to a replaced guide where the guide\'s address leads, and leaves it while the guide stays', function () {
    config(['hooli.show_drafts' => false]);
    $guideLinks = function (string $url): array {
        preg_match_all('/href="([^"]*\/guides\/[^"]*|[^"]*\/(?:medicines|medicaments|ingredients)\/[^"]*)"/', $this->get($url)->assertOk()->getContent(), $links);

        return $links[1];
    };

    // The pill list isn't in the config: the endocrine disruptors guide still leads to the progestins guide.
    expect($guideLinks('/guides/endocrine-disruptors'))->toContain('/guides/progestins-meningioma');

    // Out in English: the English guide's link leads to it. The French one stays, as the French guide does.
    config(['hooli.topics.medicines' => ['androcur', 'meningioma-pill-list']]);
    expect($guideLinks('/guides/endocrine-disruptors'))->toContain('/medicines/meningioma-pill-list')
        ->not->toContain('/guides/progestins-meningioma');
    expect($guideLinks('/fr/guides/perturbateurs-endocriniens'))->toContain('/fr/guides/progestatifs-meningiome');
    expect(Links::withoutDrafts('<a href="/guides/progestins-meningioma#sources" class="x">the list</a>'))
        ->toBe('<a href="/medicines/meningioma-pill-list" class="x">the list</a>');

    // Phthalates: a draft in English, live in French. The French link follows; the English one stays.
    config(['hooli.replaced_guides' => ['progestins-meningioma' => 'ingredients/phthalates']]);
    expect($guideLinks('/fr/guides/perturbateurs-endocriniens'))->not->toContain('/fr/guides/progestatifs-meningiome');
    expect($this->get('/fr/guides/perturbateurs-endocriniens')->getContent())
        ->toContain('<a href="/fr/ingredients/phtalates">progestatifs et méningiome</a>');
    expect(Links::withoutDrafts('<a href="/guides/progestins-meningioma">the list</a>'))->toBe('<a href="/guides/progestins-meningioma">the list</a>');
});

it('has every word of a hub in French', function () {
    $missing = [];
    app('translator')->handleMissingKeysUsing(function (string $key, array $replace, ?string $locale) use (&$missing) {
        if ($locale !== 'en') {
            $missing[] = "$locale: $key";
        }
    });

    $this->get('/fr/ingredients')->assertOk();

    expect(array_unique($missing))->toBe([]);
});
