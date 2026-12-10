<?php

use App\Guide;
use App\Kb;
use App\Topic;

// The site's own topics (resources/topics), every key of config('hooli.topics'): each is written in English and in
// French, long enough to answer its searches, calm, with what the app says of its ingredients and medicines, and the
// sources of those facts on the page. Pest lists a dataset before any test has booted the app, so the list is read
// from the app booted the way a test boots it.
dataset('topics', function () {
    $app = require __DIR__.'/../../bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    return collect($app['config']['hooli.topics'])
        ->flatMap(fn (array $keys, string $kind) => collect($keys)->mapWithKeys(fn (string $key) => ["$kind/$key" => [$kind, $key]]))
        ->all();
});

it('is written in English and French, and complete', function (string $kind, string $key) {
    foreach (['en', 'fr'] as $locale) {
        config(['hooli.show_drafts' => true]);
        $topic = Topic::get($kind, $key, $locale);
        expect($topic)->not->toBeNull("$locale/$kind/$key isn't written");
        $text = html_entity_decode(strip_tags($topic->html));
        $words = count(preg_split('/\s+/u', strip_tags($topic->html), flags: PREG_SPLIT_NO_EMPTY));
        expect($words)->toBeGreaterThanOrEqual(700)->toBeLessThanOrEqual(1400)
            ->and(mb_strlen($topic->seoTitle))->toBeLessThanOrEqual(60)
            ->and(mb_strlen($topic->description))->toBeGreaterThanOrEqual(110)->toBeLessThanOrEqual(160)
            ->and(count($topic->faq))->toBeGreaterThanOrEqual(3)
            ->and(count($topic->related))->toBeGreaterThanOrEqual(2)
            ->and(array_key_last($topic->contents))->toBe('sources');
        foreach ($topic->kb as $id) {
            $fact = Kb::substance($id) ?? Kb::medicine($id);
            expect($fact)->not->toBeNull("$id isn't in the app's kb");
            // The sources the facts card cites are on the page, as the text writes them.
            foreach ($fact['sources'] as $source) {
                expect(str_contains($text, $source))->toBeTrue("$locale/$kind/$key doesn't cite \"$source\"");
            }
            // A page with more than one item in its facts card names each, in its language.
            if (count($topic->kb) > 1) {
                expect($topic->labels)->toHaveKey($id);
            }
            // The French page gives the app's words in French itself: facts() would fill them from the English.
            if ($locale === 'fr') {
                expect($topic->translatedFacts)->toHaveKey($id);
                if (Kb::substance($id)) {
                    expect($topic->translatedFacts[$id])->toHaveKeys(['role', 'why']);
                } else {
                    expect($topic->translatedFacts[$id])->toHaveKeys(['family', 'summary', 'questions'])
                        ->and($topic->translatedFacts[$id]['questions'])->toHaveCount(count($fact['questions']));
                }
            }
        }
        foreach ($topic->related as $ref) {
            [$k, $rk] = explode('/', $ref);
            expect(in_array($rk, config("hooli.topics.$k"), true))->toBeTrue("$ref doesn't exist");
        }
    }
})->with('topics');

it('says no word that frightens, in any topic or guide', function () {
    config(['hooli.show_drafts' => true]);
    $frightening = [];

    foreach (array_keys(config('hooli.locales')) as $locale) {
        // Anywhere a reader looks: the titles, the description, the key points, the text, the FAQ, and the facts card,
        // in the app's words or, on a French page, the page's own.
        $pages = collect(config('hooli.topics'))
            ->flatMap(fn (array $keys, string $kind) => array_map(fn (string $key) => Topic::get($kind, $key, $locale), $keys))
            ->filter()
            ->mapWithKeys(fn (Topic $topic) => ["$locale/$topic->kind/$topic->key" => [$topic->title, $topic->seoTitle, $topic->short,
                $topic->description, $topic->points, $topic->html, $topic->faq, $topic->labels, $topic->facts()]])
            ->merge(collect(config('hooli.guides'))->map(fn (string $key) => Guide::get($key, $locale))
                ->mapWithKeys(fn (Guide $guide) => ["$locale/guides/$guide->key" => [$guide->title, $guide->short, $guide->description, $guide->points, $guide->html]]));
        foreach ($pages as $page => $words) {
            $read = mb_strtolower(strip_tags(collect($words)->flatten()->implode(' ')));
            foreach (['toxic', 'toxique', 'poison'] as $word) {
                if (str_contains($read, $word)) {
                    $frightening[] = "$page: $word";
                }
            }
        }
    }

    expect($frightening)->toBe([]);
});

it('links only to pages the site has, from every topic and every guide', function () {
    config(['hooli.show_drafts' => true]);
    $path = fn (string $url) => rtrim(parse_url($url, PHP_URL_PATH) ?? '', '/') ?: '/';
    $broken = [];

    foreach (array_keys(config('hooli.locales')) as $locale) {
        // What a page in this language may lead to: a topic of the config in this language, out or not, a hub, a
        // guide (even one a topic replaces: its address leads on), the guides page, the home or the privacy policy.
        $topics = collect(config('hooli.topics'))
            ->flatMap(fn (array $keys, string $kind) => array_map(fn (string $key) => Topic::get($kind, $key, $locale), $keys))
            ->filter();
        $known = collect(['home', 'guides', 'privacy', ...array_keys(config('hooli.topics'))])
            ->map(fn (string $name) => localized_route($name, locale: $locale))
            ->merge(collect(config('hooli.guides'))->map(fn (string $key) => Guide::get($key, $locale)->url()))
            ->merge($topics->map(fn (Topic $topic) => $topic->url()))
            ->map($path)
            ->all();

        $pages = $topics->mapWithKeys(fn (Topic $topic) => ["$locale/$topic->kind/$topic->key" => $topic->html])
            ->merge(collect(config('hooli.guides'))->mapWithKeys(fn (string $key) => ["$locale/guides/$key" => Guide::get($key, $locale)->html]));
        foreach ($pages as $page => $html) {
            preg_match_all('/href="(\/[^"]*)"/', $html, $links);
            foreach ($links[1] as $link) {
                if (! in_array($path($link), $known, true)) {
                    $broken[] = "$page → $link";
                }
            }
        }
    }

    expect($broken)->toBe([]);
});
