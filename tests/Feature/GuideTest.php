<?php

use App\Guide;
use App\Hub;
use App\Links;
use App\Topic;

it('has every guide in every language', function () {
    foreach (array_keys(config('hooli.locales')) as $locale) {
        foreach (config('hooli.guides') as $key) {
            expect(resource_path("guides/$locale/$key.md"))->toBeFile();
        }
    }
});

it('shows a guide with its key points, its sections and the structured data search engines read', function () {
    $guide = Guide::get('endocrine-disruptors', 'fr');

    $html = $this->get('/fr/guides/perturbateurs-endocriniens')->assertOk()
        ->assertSee('<h1 id="guide-title" class="max-w-[17em] text-[clamp(38px,5.2vw,68px)] leading-[1.04]">'.e($guide->title).'</h1>', false)
        ->assertSee($guide->points[0])
        ->assertSee('Hooli fournit des informations, pas des avis médicaux.')
        ->getContent();

    expect($guide->contents)->not->toBeEmpty();
    foreach (array_keys($guide->contents) as $id) {
        expect($html)->toContain('<h2 id="'.$id.'">')->toContain('href="#'.$id.'"');
    }
    expect($html)->toContain('<title>'.e($guide->seoTitle).'</title>')
        ->toContain('<meta property="og:type" content="article">')
        ->toContain('"@type":"Article"')
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('<link rel="alternate" hreflang="en" href="'.url('/guides/endocrine-disruptors').'">');
});

it('keeps the title of every guide short enough for search results, and its own title whole on the page', function () {
    foreach (array_keys(config('hooli.locales')) as $locale) {
        foreach (Guide::all($locale) as $guide) {
            $html = $this->get($guide->url())->assertOk()->getContent();
            preg_match('/<title>(.*)<\/title>/', $html, $title);
            expect(mb_strlen(html_entity_decode($title[1])))->toBeLessThanOrEqual(60, $title[1])
                ->and($html)->toMatch('/<h1 [^>]*>'.preg_quote(e($guide->title), '/').'<\/h1>/');
        }
    }
});

it('leads only to pages that exist', function () {
    foreach (array_keys(config('hooli.locales')) as $locale) {
        foreach (Guide::all($locale) as $guide) {
            // As the page shows it: a link to a page that isn't out yet is plain text.
            preg_match_all('/href="(\/[^"#]*)"/', Links::withoutDrafts($guide->html), $links);
            foreach ($links[1] as $link) {
                $this->get($link)->assertOk();
            }
        }
    }
});

it('lists the guides on the home page and on the guides page', function () {
    // The home lists them until the pill list and the ingredients list are out (PageTest): here, no topic is.
    config(['hooli.topics' => ['ingredients' => [], 'medicines' => [], 'conditions' => []]]);

    $this->get('/')->assertSee('Guides for the bigger questions')
        ->assertSee('href="'.url('/guides/endocrine-disruptors').'"', false);
    $this->get('/fr/guides')->assertOk()
        ->assertSee(Guide::get('cosmetic-ingredients', 'fr')->title);
});

it('answers a guide that doesn’t exist, or isn’t in that language, with a 404', function () {
    $this->get('/guides/nothing-here')->assertNotFound();
    $this->get('/guides/perturbateurs-endocriniens')->assertNotFound();
});

it('gives search engines a sitemap of every page in every language', function () {
    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
    $xml = simplexml_load_string($response->getContent());

    // The home, the guides and the privacy policy in each language, then each guide, hub and topic in the languages
    // it is out in.
    $locales = array_keys(config('hooli.locales'));
    $pages = collect($locales)->sum(fn (string $locale) => 3 + Guide::all($locale)->count() + Topic::all($locale)->count()
        + collect(config('hooli.topics'))->keys()->filter(fn (string $kind) => Hub::get($kind, $locale)->visible())->count());
    expect($xml->url)->toHaveCount($pages);
    expect($response->getContent())
        ->toContain('<xhtml:link rel="alternate" hreflang="fr" href="'.url('/fr/guides/perturbateurs-endocriniens').'"/>');
    expect(file_get_contents(public_path('robots.txt')))->toContain('Sitemap: https://gethooli.app/sitemap.xml');
});
