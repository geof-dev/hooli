<?php

use App\Article;

// What the app's Discover shows (GET /api/v1/discover): the articles, the guides and the morning tips, in the app's
// languages. The phone gets everything and picks for the person itself, so nothing about them is ever asked.

function discover(string $locale = 'en'): array
{
    return test()->getJson("/api/v1/discover?locale=$locale")->assertOk()->json();
}

it('gives every article, ready to draw, with no cookie', function () {
    $this->get('/api/v1/discover?locale=en')->assertOk()->assertHeaderMissing('Set-Cookie');
    $articles = discover()['articles'];

    expect(array_column($articles, 'id'))->toBe(config('hooli.articles'));
    foreach ($articles as $article) {
        expect(array_keys($article))->toBe(['id', 'section', 'for', 'hormones', 'title', 'lead', 'image', 'thumb', 'minutes', 'published', 'blocks', 'sources']);
    }
});

it('gives the words of the language asked for, and English for one the app does not speak', function () {
    $id = config('hooli.articles')[0];
    $title = fn (string $locale) => collect(discover($locale)['articles'])->firstWhere('id', $id)['title'];

    expect($title('fr'))->toBe(Article::get($id, 'fr')->title)->not->toBe($title('en'))
        ->and($title('ru'))->toBe(Article::get($id, 'ru')->title)
        ->and($title('xx'))->toBe($title('en'))
        ->and(test()->getJson('/api/v1/discover?locale[]=et')->assertOk()->json('articles.0.title'))->toBe(discover()['articles'][0]['title']);
});

it('turns the text into blocks: headings, text, lists and notes, with what is in bold', function () {
    expect(Article::blocks("One **two** three\nfour.\n\n## A heading\n\n- **First**, then\n- second\n\n> A [note](/x).\n"))->toBe([
        ['type' => 'text', 'spans' => [['text' => 'One ', 'strong' => false], ['text' => 'two', 'strong' => true], ['text' => ' three four.', 'strong' => false]]],
        ['type' => 'heading', 'text' => 'A heading'],
        ['type' => 'list', 'items' => [[['text' => 'First', 'strong' => true], ['text' => ', then', 'strong' => false]], [['text' => 'second', 'strong' => false]]]],
        ['type' => 'note', 'spans' => [['text' => 'A note.', 'strong' => false]]],
    ]);
});

it('answers 304 to an app that already has it', function () {
    $etag = $this->get('/api/v1/discover?locale=et')->assertOk()->headers->get('ETag');

    expect($etag)->not->toBeEmpty();
    $this->get('/api/v1/discover?locale=et', ['If-None-Match' => $etag])->assertStatus(304);
});

it('keeps a draft from the app, unless drafts are shown', function () {
    $id = config('hooli.articles')[0];
    $article = Article::get($id, 'en');

    expect($article->visible())->toBeTrue();
    config(['hooli.articles_path' => base_path('tests/fixtures/articles'), 'hooli.articles' => ['draft', 'out']]);
    config(['hooli.show_drafts' => false]);
    expect(array_column(discover()['articles'], 'id'))->toBe(['out']);
    config(['hooli.show_drafts' => true]);
    expect(array_column(discover()['articles'], 'id'))->toBe(['draft', 'out']);
});

it('lists the guides, in English or French, with their whole address', function (string $locale, string $at) {
    $guides = discover($locale)['guides'];

    expect($guides)->not->toBeEmpty()->and($guides[0]['url'])->toStartWith(url($at));
    foreach ($guides as $guide) {
        expect(array_keys($guide))->toBe(['id', 'title', 'minutes', 'url'])->and($guide['url'])->toStartWith('http');
        $this->get($guide['url'])->assertOk();
    }
})->with([['en', '/guides/'], ['fr', '/fr/guides/'], ['ru', '/guides/'], ['et', '/guides/']]);

it('has every article whole in each language: its words, its sources and both pictures', function () {
    $flags = ['thyroid', 'meningioma', 'endometriosis', 'pcos', 'pregnancy', 'menopause', 'general', 'levothyroxine', 'contraceptive', 'progestin', 'hrt'];
    $hormones = ['oestrogen', 'testosterone', 'thyroid', 'progesterone', 'cortisol', 'insulin'];

    foreach (config('hooli.articles') as $key) {
        $shapes = [];
        foreach (config('hooli.app_locales') as $locale) {
            $article = Article::get($key, $locale)->toApp();
            $shapes[$locale] = array_map(fn (array $b) => $b['type'].count($b['items'] ?? []), $article['blocks']);
            expect($article['section'])->toBeIn(['bathroom', 'food', 'home', 'medicine'])
                ->and(array_diff($article['for'], $flags))->toBe([])
                ->and(array_diff($article['hormones'], $hormones))->toBe([])
                ->and(mb_strlen($article['title']))->toBeLessThanOrEqual(46, "$key, $locale: the title is too long for a card")
                ->and(mb_strlen($article['lead']))->toBeLessThanOrEqual(90, "$key, $locale: the line under the title is too long")
                ->and($article['sources'])->not->toBeEmpty();
        }
        // A translation says as much as the English: the same headings, lists and notes, in the same order.
        expect(array_unique($shapes, SORT_REGULAR))->toHaveCount(1, "$key isn't the same in every language");
        foreach (['', '-small'] as $size) {
            expect(public_path("images/articles/$key$size.jpg"))->toBeFile();
        }
    }
});

it('says no word that frightens', function () {
    foreach (config('hooli.app_locales') as $locale) {
        $text = mb_strtolower(json_encode(discover($locale), JSON_UNESCAPED_UNICODE));
        foreach (['toxic', 'poison', 'danger', 'toxique', 'mürgi', 'ohtlik', 'токсич', 'яд ', ' опасн'] as $word) {
            expect(str_contains($text, $word))->toBeFalse("\"$word\" in $locale");
        }
    }
});

it('has as many morning tips and weekly checks in each language, and checks of categories a product can have', function () {
    $of = collect(config('hooli.app_locales'))->mapWithKeys(fn (string $locale) => [$locale => discover($locale)]);

    expect($of->map(fn (array $d) => count($d['tips']))->unique())->toHaveCount(1)
        ->and(count($of['en']['tips']))->toBeGreaterThanOrEqual(6)
        ->and($of->map(fn (array $d) => array_column($d['checks'], 'id'))->unique())->toHaveCount(1)
        ->and(count($of['en']['checks']))->toBeGreaterThanOrEqual(6);
    foreach ($of['ru']['checks'] as $check) {
        expect(array_keys($check))->toBe(['id', 'title', 'categories', 'count'])
            ->and($check['title'])->toBeString()->not->toBeEmpty()
            ->and(array_diff($check['categories'], config('hooli.categories')))->toBe([])
            ->and($check['count'])->toBeGreaterThanOrEqual(2);
    }
});
