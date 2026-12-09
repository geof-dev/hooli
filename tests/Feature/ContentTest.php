<?php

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
            ->and(array_key_last($topic->contents))->toBe('sources')
            ->and(mb_strtolower(strip_tags($topic->html)))->not->toContain('toxic')->not->toContain('toxique')->not->toContain('poison');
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

it('starts every page as a draft', function (string $kind, string $key) {
    expect(Topic::get($kind, $key, 'en')->live)->toBeFalse();
})->with('topics');
