# New home page and ranking pages (EN + FR) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give gethooli.app a home page that sells the app, and ingredient, medicine and condition pages in English and French that answer what people search, each going live once checked.

**Architecture:** Laravel routes per language (as today). A topic is a Markdown file per language with front matter, read by `App\Topic` like `App\Guide` reads guides; its facts come from `resources/data/kb.json`, exported from the app's `src/kb`. Drafts are hidden in production and visible locally. Blade + Tailwind 4, a few lines of plain JS.

**Tech Stack:** Laravel 13, Blade, Tailwind 4, league/commonmark (front matter, tables), Pest 5, Vite, node (for the kb export), Python 3 + Pillow (pictures).

**Spec:** `docs/superpowers/specs/2026-12-09-seo-site-redesign-design.md`. Read it before any task. Mockup of the home page: `.superpowers/brainstorm/83993-1796812615/content/home-mix.html` (open it in a browser).

## Global Constraints

- Languages: `en` (no prefix) and `fr` (`/fr`). Nothing in Estonian remains except redirects.
- No cookies, no trackers, no analytics: every page keeps `assertHeaderMissing('Set-Cookie')`.
- Level words, exactly: `fine` "No concern" / "Rien à signaler", `know` "Worth knowing" / "Bon à savoir", `swap` "Better to swap" / "Mieux vaut remplacer". Tags use `.tag-fine`, `.tag-know`, `.tag-swap`; nothing red.
- Never tell a reader to stop or change a medicine on their own: always "talk to your doctor" / "parlez-en à votre médecin".
- Banned words in page text: "toxic", "toxique", "poison". No ratings, download counts, testimonials, or "reviewed" claims unless `reviewed_by` is filled.
- The disclaimer, verbatim, on every topic page and the home: "Hooli provides information, not medical advice. It does not replace diagnosis or treatment by a health professional. Always talk to your doctor before changing a medication." (French: the existing `lang/fr.json` entries).
- Every visible word goes through `__()`; French in `lang/fr.json`. `LanguageTest` fails on a missing French word.
- Store links come from `config('hooli.stores')`; badges are the stores' own artwork at 48 px high (`partials/store-badges`).
- Voice: plain words, calm, short sentences, like `resources/guides/en/endocrine-disruptors.md`.
- Run `php artisan test` (currently 79 passing) at the end of every task; `npm run build` when views or CSS change.
- Commits: plain-sentence messages like the repo's history, ending with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`. Branch `seo-site-redesign`; never commit to `main`.

## Review Focus

1. A topic live in English but still a draft in French (or the reverse): its hreflang, language menu and sitemap must list only the live translation, never a 404. (Task 3)
2. Markdown that links to a draft page (`[phthalates](/ingredients/phthalates)` while phthalates is a draft): in production the link becomes plain text, never a link to a 404. Applies to guides too. (Task 4)
3. Old addresses the app and Google hold: `/et/juhendid/*` and `/guides/progestins-meningioma` (before and after the pill list goes live) always 301 to a page that answers 200; `/et/privaatsus` keeps answering 200 in Estonian. (Tasks 1, 4)
4. Search typed with accents, capitals or another name: "Phénoxyéthanol", "OXYBENZONE", "parabène" find their page. (Task 4)
5. "Get the app" without JavaScript, or on a computer: it lands on the badges in the footer (`#get-the-app`), never a dead button. (Task 5)

---

## File Structure

- `app/Topic.php`: one topic page in one language (read, visibility, URL, translations, related, facts).
- `app/Hub.php`: a hub's own words (title, description, intro) per kind and language.
- `app/Kb.php`: the app's facts from `resources/data/kb.json`.
- `app/Links.php`: unwraps links to pages that aren't visible.
- `app/Http/Controllers/TopicController.php`: hub and topic pages.
- `resources/topics/{locale}/{kind}/{key}.md`, `resources/topics/{locale}/{kind}.md` (hub words).
- `resources/views/topics/{index,show,facts,card,search}.blade.php`, `resources/views/partials/app-card.blade.php`.
- `scripts/export-kb.mjs`, `resources/data/kb.json`, `scripts/app-screens.py`, `public/images/app/*.webp`.
- `tests/fixtures/topics/...` (test topics), `tests/Feature/{TopicTest,HubTest,KbTest,RedirectTest,ContentTest}.php`.

---

### Task 1: English and French only

**Files:**
- Modify: `config/hooli.php` (`locales`), `routes/web.php`, `scripts/pictures.py` (drop `et` from `SHARE_WORDS`), `tests/Feature/{LanguageTest,GuideTest,PageTest,PrivacyTest}.php`
- Delete: `lang/et.json`, `resources/guides/et/`, `public/images/og-et.jpg`, `public/images/badges/google-play-et.png`
- Keep: `resources/privacy/et.md` (owner's decision 2026-12-09: the app speaks Estonian, so its privacy policy stays in Estonian at `/et/privaatsus`, outside the site's languages)
- Create: `resources/views/privacy-et.blade.php` (a plain page: logo, the policy, the contact address; no header menu, no language menu)
- Create: `tests/Feature/RedirectTest.php`

**Interfaces:**
- Produces: `config('hooli.retired.et_guides')`: `['hormoonhairijad' => 'endocrine-disruptors', 'progestiinid-meningeoom' => 'progestins-meningioma', 'kosmeetika-koostisosad-hormoonid' => 'cosmetic-ingredients']` (Estonian slug => guide key).

- [ ] **Step 1: Write the failing test** `tests/Feature/RedirectTest.php`

```php
it('sends every old Estonian address to its English page, for good', function (string $from, string $to) {
    $this->get($from)->assertStatus(301)->assertRedirect($to);
    $this->get($to)->assertOk();
})->with([
    ['/et', '/'],
    ['/et/juhendid', '/guides'],
    ['/et/juhendid/hormoonhairijad', '/guides/endocrine-disruptors'],
    ['/et/juhendid/progestiinid-meningeoom', '/guides/progestins-meningioma'],
    ['/et/juhendid/kosmeetika-koostisosad-hormoonid', '/guides/cosmetic-ingredients-hormones'],
    ['/et/juhendid/nothing-here', '/guides'],
    ['/et/anything/else', '/'],
]);

it('keeps the privacy policy in Estonian for the app\'s users, apart from the site', function () {
    $html = $this->get('/et/privaatsus')->assertOk()->assertHeaderMissing('Set-Cookie')
        ->assertSee('<html lang="et">', false)->assertSeeText('Privaatsuspoliitika')->getContent();
    expect($html)->toContain('<link rel="canonical" href="'.url('/et/privaatsus').'">')
        ->not->toContain('hreflang=')->not->toContain('href="'.url('/et').'"');
    $this->get('/sitemap.xml')->assertDontSee('/et/privaatsus');
});

it('speaks only English and French', function () {
    expect(array_keys(config('hooli.locales')))->toBe(['en', 'fr']);
    $html = $this->get('/')->getContent();
    expect($html)->not->toContain('hreflang="et"')->not->toContain('Eesti');
});
```

- [ ] **Step 2: Run it to see it fail**: `php artisan test --filter=RedirectTest`. Expected: FAIL (`/et` answers 200).

- [ ] **Step 3: Implement.** Remove `et` from `locales`; add `retired.et_guides`. In `routes/web.php`, after the locale loop: `Route::permanentRedirect('et', '/')`, `Route::permanentRedirect('et/juhendid', '/guides')`, `Route::get('et/juhendid/{slug}', ...)` 301 to `Guide::get($key, 'en')->url()` or `/guides` when the slug isn't in the map, `Route::get('et/privaatsus', ...)` rendering `resources/privacy/et.md` in `privacy-et.blade.php` (`lang="et"`, its own canonical, no hreflang, Estonian words from the file's front matter, not `__()`), and a last `Route::get('et/{any}', ...)->where('any', '.*')` 301 to `/`. Delete the Estonian files. Update the existing tests: drop every Estonian assertion (`LanguageTest` loops `['fr', 'en']`; `GuideTest` sitemap count becomes `2 * (3 + count(config('hooli.guides')))`, its hreflang assertion loses `et`; `PageTest` badge loop `['en', 'fr']`; `PrivacyTest` keeps `/et/privaatsus` answering 200 in Estonian but drops its hreflang and footer assertions). In `scripts/pictures.py` remove the `'et'` entry.

- [ ] **Step 4: Run all tests**: `php artisan test`. Expected: all pass.

- [ ] **Step 5: Commit**: "Take Estonian off the site, and send its old addresses to the English pages".

---

### Task 2: The app's facts, exported

**Files:**
- Create: `scripts/export-kb.mjs`, `resources/data/kb.json`, `app/Kb.php`, `tests/Feature/KbTest.php`

**Interfaces:**
- Produces `resources/data/kb.json`: `{"exported": "YYYY-MM-DD", "substances": {id: {names: string[], role: string, level: "fine"|"know"|"swap", levelFor: {flag: level}, why: string, forYou: {flag: string}, hormones: {hormone: "lab"|"animal"|"human"}, sources: string[]}}, "medicines": {id: {names: string[], family: string, tone: "doctor"|"info", summary: string, tips: string[], forYou: {flag: string}, questions: string[], sources: string[]}}}`. Texts are the English (`en`) strings only; `hormones` comes from `STUDIED` in `hormones.ts` (`{}` when absent); missing optional fields are `{}`/`[]`.
- Produces `App\Kb`: `Kb::substance(string $id): ?array`, `Kb::medicine(string $id): ?array`, `Kb::exported(): string`. Reads the file once per request.

- [ ] **Step 1: Write the failing test** `tests/Feature/KbTest.php`

```php
use App\Kb;

it('knows what the app knows', function () {
    expect(Kb::substance('banned-phthalates')['level'])->toBe('swap')
        ->and(Kb::substance('propylparaben')['level'])->toBe('know')
        ->and(Kb::substance('pfas')['hormones'])->toBe(['thyroid' => 'human'])
        ->and(Kb::substance('propylparaben')['sources'])->toContain('Commission Regulation (EU) No 1004/2014')
        ->and(Kb::medicine('medroxyprogesterone')['questions'])->not->toBeEmpty()
        ->and(Kb::medicine('cyproterone')['family'])->toBe('Progestin')
        ->and(Kb::substance('nothing'))->toBeNull()
        ->and(Kb::medicine('desogestrel'))->toBeNull();
});
```

- [ ] **Step 2: Run it**: `php artisan test --filter=KbTest`. Expected: FAIL (class `App\Kb` not found).

- [ ] **Step 3: Write `scripts/export-kb.mjs`** on the pattern of `~/Herd/run42/scripts/export-training-data.mjs`: copy `types.ts`, `substances.ts`, `medicines.ts`, `hormones.ts` and `match.ts` from `~/MobileApps/hooli/src/kb` (or the path in `argv[2]`) to a temp dir, compile with the app's `node_modules/typescript/bin/tsc` (`--module commonjs --target es2020 --skipLibCheck`, ignore a non-zero exit when JS is emitted), `require` `SUBSTANCES`, `MEDICINES`, `STUDIED`, and write the shape above with today's date. Header comment: how to run it and "re-run whenever src/kb changes in the app". Run it: `node scripts/export-kb.mjs`.

- [ ] **Step 4: Implement `App\Kb`** in `app/Kb.php` (static, memoised `json_decode` of the file).

- [ ] **Step 5: Run all tests**: `php artisan test`. Expected: all pass.

- [ ] **Step 6: Commit**: "Export the app's notes on ingredients and medicines, for the site's pages".

---

### Task 3: Topic pages, and drafts that stay hidden

**Files:**
- Create: `app/Topic.php`, `app/Http/Controllers/TopicController.php`, `resources/views/topics/show.blade.php`, `resources/views/topics/facts.blade.php`, `resources/views/partials/app-card.blade.php`, `tests/fixtures/topics/{en,fr}/...`, `tests/Feature/TopicTest.php`
- Modify: `config/hooli.php`, `routes/web.php`, `resources/css/app.css` (add `.tag-swap`: background `var(--color-blush)`, color `var(--color-clay)`), `lang/fr.json`, `resources/views/guides/breadcrumbs.blade.php` (accept a hub link)

**Interfaces:**
- Consumes: `App\Kb` (Task 2).
- Config: `hooli.topics_path` (default `resource_path('topics')`), `hooli.show_drafts` (default `env('HOOLI_SHOW_DRAFTS', env('APP_ENV') === 'local')`), `hooli.topics` = `['conditions' => [...keys], 'medicines' => [...], 'ingredients' => [...]]` (empty lists for now; Tasks 6–8 fill them), and per locale `kinds`: en `['ingredients' => 'ingredients', 'medicines' => 'medicines', 'conditions' => 'conditions']`, fr `['ingredients' => 'ingredients', 'medicines' => 'medicaments', 'conditions' => 'sante']`.
- Routes, inside the locale loop: per kind, `{kinds[kind]}` named `{kind}` (hub, Task 4 fills it) and `{kinds[kind]}/{slug}` named `{kind}.show`, both to `TopicController` with `->defaults('kind', $kind)`.
- Front matter of a topic: `slug`, `title`, `seo_title`, `short`, `description`, `level` (optional, ingredients: the tag the hub shows), `points` (list), `kb` (list of kb ids, may be empty), `facts` (French only: per kb id, substances `{role, why}`, medicines `{family, summary, questions: [...]}`, same number of questions as the kb), `related` (list of `kind/key`), `faq` (list of `{q, a}`), `reviewed_by` (optional `{name, title}`), `live` (bool, default false), `published`, `updated`. The body's last H2 is "Sources" / "Sources".
- Produces `App\Topic` (readonly properties for each front-matter field, in camelCase: `seoTitle`, `reviewedBy`, …; plus `kind`, `key`, `locale`, `html`, `contents`, `minutes`):
  - `Topic::get(string $kind, string $key, string $locale): ?self` (null when the file is missing)
  - `Topic::all(string $locale, ?string $kind = null): Collection<self>`: visible topics in config order
  - `Topic::find(string $kind, string $locale, string $slug): ?self`: visible only
  - `Topic::showDrafts(): bool`
  - `$topic->visible(): bool` (`live || showDrafts()`), `$topic->url(): string`, `$topic->translations(): Collection<string, self>` (visible only, keyed by locale), `$topic->related(): Collection<self>` (visible only), `$topic->facts(): list<array>` (each kb entry with `id`, the French `facts` texts merged over the English on French pages).

- [ ] **Step 1: Write fixtures.** `tests/fixtures/topics/en/ingredients/parabens.md` (live, `kb: [propylparaben, banned-parabens]`, `related: [ingredients/phthalates]`, two FAQ items, a link in the body to `/ingredients/phthalates`), `en/ingredients/phthalates.md` (draft), `fr/ingredients/parabens.md` (slug `parabenes`, live, `facts` for both ids), `en/medicines/androcur.md` (live, `kb: [cyproterone]`); no French androcur. Tests set `config(['hooli.topics_path' => base_path('tests/fixtures/topics'), 'hooli.topics' => ['ingredients' => ['parabens', 'phthalates'], 'medicines' => ['androcur'], 'conditions' => []]])` in a `beforeEach`.

- [ ] **Step 2: Write the failing tests** `tests/Feature/TopicTest.php`

```php
it('shows a live topic with its facts, its FAQ and what search engines read', function () {
    $html = $this->get('/ingredients/parabens')->assertOk()->assertHeaderMissing('Set-Cookie')
        ->assertSee('Better to swap')->assertSee('Worth knowing')          // banned-parabens, propylparaben
        ->assertSee('Commission Regulation (EU) No 1004/2014')
        ->assertSeeText('Hooli provides information, not medical advice.')
        ->getContent();
    expect($html)->toContain('"@type":"Article"')->toContain('"@type":"BreadcrumbList"')->toContain('"@type":"FAQPage"')
        ->toContain('<link rel="canonical" href="'.url('/ingredients/parabens').'">')
        ->toContain('<link rel="alternate" hreflang="fr" href="'.url('/fr/ingredients/parabenes').'">')
        ->not->toContain('reviewedBy');
});

it('hides a draft in production and shows it, marked, locally', function () {
    config(['hooli.show_drafts' => false]);
    $this->get('/ingredients/phthalates')->assertNotFound();
    config(['hooli.show_drafts' => true]);
    $this->get('/ingredients/phthalates')->assertOk()->assertSee('Draft')->assertSee('<meta name="robots" content="noindex">', false);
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
```

- [ ] **Step 3: Run them**: `php artisan test --filter=TopicTest`. Expected: FAIL (route not defined).

- [ ] **Step 4: Implement** `App\Topic` (on the pattern of `App\Guide::read`: CommonMark with front matter and tables, H2 ids, contents, minutes), the routes, `TopicController::show(string $kind, string $slug)`, and `topics/show.blade.php` in the style of the mockup's direction C and `guides/show.blade.php`: breadcrumbs (Hooli / hub / short), H1, description, "Updated" date and minutes, "In short" points, the facts card (`topics/facts`: per substance the level tag, role, why, "Studied for" with each hormone and its evidence ("in lab studies", "in animal studies", "in studies of people"), sources; per medicine family, summary, tips, the questions for the doctor), the body (`.prose`), the FAQ as `<details>` like the home page's, the disclaimer, related topics, and `partials/app-card` (pine card, real sun-cream screen once Task 5 adds the images; until then the store badges only). JSON-LD: `Article` (as guides do, plus `reviewedBy` `{"@type":"Person","name","jobTitle"}` only when `reviewed_by` is set), `BreadcrumbList`, `FAQPage` when `faq` is not empty. A draft that is shown renders a "Draft" banner and `<meta name="robots" content="noindex">` (add a `$robots` slot to `layouts/site.blade.php`). Pass `alternates` from `$topic->translations()->map->url()`. Add every new word to `lang/fr.json`.

- [ ] **Step 5: Run all tests**: `php artisan test`. Expected: all pass. `npm run build` succeeds.

- [ ] **Step 6: Commit**: "Pages for ingredients, medicines and conditions, each hidden until it goes live".

---

### Task 4: Hubs, search, sitemap, and links that never lead to a draft

**Files:**
- Create: `app/Hub.php`, `app/Links.php`, `resources/views/topics/index.blade.php`, `resources/views/topics/card.blade.php`, `resources/views/topics/search.blade.php`, `resources/topics/{en,fr}/{ingredients,medicines,conditions}.md`, `tests/fixtures/topics/{en,fr}/{ingredients,medicines,conditions}.md`, `tests/fixtures/topics/en/medicines/meningioma-pill-list.md` (live, slug `meningioma-pill-list`), `tests/Feature/HubTest.php`
- Modify: `app/Http/Controllers/TopicController.php` (`index`), `app/Http/Controllers/SitemapController.php`, `resources/views/sitemap.blade.php`, `app/Http/Controllers/GuideController.php`, `app/Guide.php`, `config/hooli.php`, `resources/js/app.js`, `resources/views/guides/show.blade.php`, `tests/Feature/GuideTest.php`

**Interfaces:**
- Consumes: `App\Topic` (Task 3).
- Hub front matter: `title`, `seo_title`, `description`; body: a short intro. English ingredients hub title: "Endocrine disruptors list: every ingredient Hooli checks"; French: "Liste des perturbateurs endocriniens : tous les ingrédients que Hooli vérifie". Medicines: "Medicines and hormones: what to know, what to ask" / "Médicaments et hormones : ce qu’il faut savoir, ce qu’il faut demander". Conditions: "Your hormones, your situation" / "Vos hormones, votre situation".
- Produces `App\Hub::get(string $kind, string $locale): self` (`kind`, `locale`, `title`, `seoTitle`, `description`, `html`, `url()`, `topics(): Collection<Topic>` visible, `visible(): bool` = has a visible topic).
- Produces `App\Links::withoutDrafts(string $html): string`: every `<a href="/...">` whose path is a topic or hub address that isn't visible becomes its inner HTML.
- Produces the search index: `Topic::searchIndex(string $locale): array` = list of `{title, short, url, kind, terms}`, `terms` = lowercase ASCII (`Str::ascii`) of title, short, the kb `names` and the front matter's optional `aliases` list.
- Config: `hooli.replaced_guides` = `['progestins-meningioma' => 'medicines/meningioma-pill-list']`.

- [ ] **Step 1: Write the failing tests** `tests/Feature/HubTest.php` (same fixtures `beforeEach` as Task 3, with the fixture hub files)

```php
it('lists the visible topics of a hub, with their tags, and leaves drafts out', function () {
    config(['hooli.show_drafts' => false]);
    $this->get('/ingredients')->assertOk()->assertSee('/ingredients/parabens')->assertDontSee('/ingredients/phthalates');
    $this->get('/conditions')->assertNotFound();      // no visible topic
});

it('makes a link to a draft plain text', function () {
    config(['hooli.show_drafts' => false]);
    $this->get('/ingredients/parabens')->assertOk()->assertDontSee('href="/ingredients/phthalates"', false);
    expect(App\Links::withoutDrafts('<p><a href="/ingredients/phthalates">phthalates</a> and <a href="/privacy">privacy</a></p>'))
        ->toBe('<p>phthalates and <a href="/privacy">privacy</a></p>');
});

it('finds a page by any of its names, accents and capitals aside', function () {
    $entry = collect(App\Topic::searchIndex('fr'))->firstWhere('url', url('/fr/ingredients/parabenes'));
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
```

- [ ] **Step 2: Run them**: `php artisan test --filter=HubTest`. Expected: FAIL.

- [ ] **Step 3: Implement.** `TopicController::index(string $kind)` 404s when the hub isn't visible; `topics/index` shows the hub's H1, description, intro, the search box, then `topics/card` rows (title, short, ingredients' `level` tag). `topics/search`: an `<input type="search" hidden data-topic-search>` and the index in `<script type="application/json" data-topic-index>`; `app.js` unhides the input, normalises the query (`toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '')`), and shows up to 8 matching entries as links under it. Apply `Links::withoutDrafts` to topic and guide HTML. Sitemap: each page is `['urls' => [locale => url], 'lastmod' => 'Y-m-d'|null]`; add hubs and visible topics with only their visible translations; topics' `lastmod` is `updated`. `Guide::all()` leaves out a guide in `replaced_guides` whose topic is live; `GuideController::show` 301s it to that topic in the same language (English topic for English, French for French, the hub when that language's topic isn't live). Update `GuideTest`'s sitemap count accordingly. Write the six real hub files (short intros, two or three sentences each).

- [ ] **Step 4: Run all tests**: `php artisan test`. Expected: all pass.

- [ ] **Step 5: Commit**: "Hubs and search for the new pages, in the sitemap, with no link to a page that isn't out yet".

---

### Task 5: The new home page, header and footer

**Files:**
- Create: `scripts/app-screens.py`, `public/images/app/{home,sun,chocolate,ibuprofen}-{397,794}.webp`
- Modify: `resources/views/landing.blade.php` (rewrite), `resources/views/layouts/site.blade.php` (header, footer, `#get-the-app`), `resources/css/app.css` (remove `.phone` scan styles, add the hero), `resources/js/app.js` (remove the scan observer, add the store button), `scripts/pictures.py` (new headline in `SHARE_WORDS`), `public/images/og.jpg`, `public/images/og-fr.jpg`, `lang/fr.json`, `tests/Feature/PageTest.php`, `tests/Feature/LanguageTest.php` (the French home headline), `tests/Feature/GuideTest.php` (the home's guides heading)
- Delete: `resources/views/partials/phone-scan.blade.php`, `resources/views/partials/medication-card.blade.php` (when unused)

**Interfaces:**
- Consumes: `Topic::all`, `Hub::get(...)->visible()`, `Topic::searchIndex`, `topics/search`, `Guide::all` (Tasks 3–4).

- [ ] **Step 1: Write the failing tests**, replacing the first test of `tests/Feature/PageTest.php`

```php
it('shows the new home page, section by section', function () {
    $this->get('/')->assertOk()
        ->assertSee('The hormone scanner')
        ->assertSee('Your home, scored for your hormones.')
        ->assertSee('Scan anything. Get a calm, clear answer.')
        ->assertSee('Look anything up, in plain words')
        ->assertSee('Why I built Hooli')
        ->assertSee('Questions and answers')
        ->assertSee(asset('images/app/home-794.webp'));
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

it('links the hub only to visible pages', function () {
    config(['hooli.topics_path' => base_path('tests/fixtures/topics'), 'hooli.show_drafts' => false,
        'hooli.topics' => ['ingredients' => ['parabens', 'phthalates'], 'medicines' => ['androcur'], 'conditions' => []]]);
    $this->get('/')->assertSee('href="'.url('/ingredients/parabens').'"', false)->assertDontSee('/ingredients/phthalates');
});
```

Keep the existing tests on the disclaimer, cookies, no waitlist and store links (update their text where the page changed).

- [ ] **Step 2: Run them**: `php artisan test --filter=PageTest`. Expected: FAIL.

- [ ] **Step 3: Pictures.** `scripts/app-screens.py` (Pillow): from `~/MobileApps/hooli/marketing` take `ig-01-its-just/img/screen1.png` (home), `ig-01-its-just/img/screen2.png` (sun), `yt-03-the-pill/art/screen3.png` (chocolate), `yt-03-the-pill/art/screen4.png` (ibuprofen) and write WebP at 794 and 397 px wide, quality 82. Run it. In `pictures.py` set the share words to the new headline ("Your home, scored / for your hormones." and the French "Votre maison, notée / pour vos hormones."), run `python3 scripts/pictures.py`.

- [ ] **Step 4: Build the page** from the mockup (`home-mix.html`), in Blade and Tailwind with the site's tokens: the pine hero (radial gradient, house outline SVG, the home screen as LCP image with `fetchpriority="high"`, the sun screen behind, the floating "40 Sun cream SPF 50 / Better to swap" card, `partials/store-badges`); the four scans with their scores and tags; the hub ("Look anything up, in plain words", `topics/search`, the three columns from `Topic::all($locale, $kind)` with a hub link per column, a column hidden when it has no visible topic); two lead cards (the meningioma pill list and the ingredients hub, each only when visible; otherwise the guides list); "Why I built Hooli" (today's story, shortened as in the mockup); the trust strip; the FAQ (today's, keep `FAQPage`; drop the "Is Hooli free?" item, prices are set in the app). JSON-LD adds `MobileApplication` (`name`, `operatingSystem` "iOS, Android", `applicationCategory` "HealthApplication", `offers` price 0, `installUrl` both stores). French words in `lang/fr.json`, in the site's French voice.

- [ ] **Step 5: Header and footer** in `layouts/site.blade.php`: header links to the visible hubs, Guides, the language menu, and "Get the app" (`<a href="#get-the-app" data-get-app data-ios="…" data-android="…">`; `app.js` sends iPhone/iPad (`/iPhone|iPad|iPod/`) to the App Store and Android to Google Play, and leaves the anchor otherwise). On the home page the header sits on the pine hero (cream text). Footer: the brand line, `id="get-the-app"` around the store badges, the visible hubs and guides, language, privacy, the disclaimer, the trademark lines.

- [ ] **Step 6: Run all tests and build**: `php artisan test` then `npm run build`. Expected: all pass. Open http://hooli.test at 390 px and 1280 px wide and compare with the mockup.

- [ ] **Step 7: Commit**: "A new home page that shows the app, and a way to it from every page".

---

### Task 6: Condition pages

**Files:**
- Create: `resources/topics/{en,fr}/conditions/{pcos,meningioma,endometriosis,thyroid,pregnancy,menopause}.md`, `tests/Feature/ContentTest.php`
- Modify: `config/hooli.php` (`topics.conditions` in that order)

**Interfaces:**
- Consumes: the front matter of Task 3; `App\Kb`.
- English slugs: `pcos-pmos`, `meningioma`, `endometriosis`, `thyroid`, `pregnancy`, `menopause`. French: `sopk-smop`, `meningiome`, `endometriose`, `thyroide`, `grossesse`, `menopause`.

- [ ] **Step 1: Write the failing test** `tests/Feature/ContentTest.php`, over the real `resources/topics` and every key in `config('hooli.topics')`

```php
use App\Kb;

dataset('topics', fn () => collect(config('hooli.topics'))->flatMap(fn ($keys, $kind) => array_map(fn ($key) => [$kind, $key], $keys))->all());

it('is written in English and French, and complete', function (string $kind, string $key) {
    foreach (['en', 'fr'] as $locale) {
        config(['hooli.show_drafts' => true]);
        $topic = App\Topic::get($kind, $key, $locale);
        expect($topic)->not->toBeNull();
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
            expect($fact)->not->toBeNull();
            foreach ($fact['sources'] as $source) {
                expect($topic->html)->toContain(e($source));
            }
            if ($locale === 'fr') {
                expect($topic->facts()[array_search($id, $topic->kb)])->toHaveKeys(Kb::substance($id) ? ['role', 'why'] : ['family', 'summary', 'questions']);
            }
        }
        foreach ($topic->related as $ref) {
            [$k, $rk] = explode('/', $ref);
            expect(in_array($rk, config("hooli.topics.$k"), true))->toBeTrue("$ref doesn't exist");
        }
    }
})->with('topics');

it('starts every page as a draft', function (string $kind, string $key) {
    expect(App\Topic::get($kind, $key, 'en')->live)->toBeFalse();
})->with('topics');
```

(A `related` entry may point to a topic of a later task: list only keys that exist by the end of the task, and add the rest in Tasks 7–8.)

- [ ] **Step 2: Run it**: `php artisan test --filter=ContentTest`. Expected: FAIL (no file).

- [ ] **Step 3: Write the twelve pages.** Each answers its searches from the spec ("Search evidence"); H2s in the form of those searches; what matters in products, food and medicines for that situation, in the app's own words (`src/kb` `forYou` notes for that flag); links to ingredient and medicine pages (they render as plain text until those go live); the app card. PCOS/PMOS: the 12 May 2026 rename (Monash, Endocrine Society, The Lancet; three-year transition to 2028), symptoms, insulin resistance, food, what the app changes with the PCOS profile. Meningioma: living with or after a meningioma; links to the pill list rather than repeating it. French pages are written for French readers (ANSM, French brand names), not translated word for word. Every fact has its source in the page's "Sources" section; verify each against the source (web) before writing it. `live: false`.

- [ ] **Step 4: Run all tests**: `php artisan test`. Expected: all pass. With `HOOLI_SHOW_DRAFTS=true`, read each page on http://hooli.test.

- [ ] **Step 5: Commit**: "Write the condition pages, in English and French, as drafts".

---

### Task 7: Medicine pages, and the pill list that replaces the progestins guide

**Files:**
- Create: `resources/topics/{en,fr}/medicines/{meningioma-pill-list,depo-provera,desogestrel,androcur,lutenyl,luteran,visanne,combined-pill,levothyroxine}.md`
- Modify: `config/hooli.php` (`topics.medicines` in that order, and `replaced_guides` pointing to `medicines/meningioma-pill-list`, already set in Task 4)

**Interfaces:**
- kb ids: `meningioma-pill-list` [cyproterone, nomegestrol, chlormadinone, medroxyprogesterone, dienogest]; `depo-provera` [medroxyprogesterone]; `androcur` [cyproterone]; `lutenyl` [nomegestrol]; `luteran` [chlormadinone]; `visanne` [dienogest]; `combined-pill` [combined-contraceptive]; `levothyroxine` [levothyroxine]; `desogestrel` [] (not in the app: the owner chose to publish it first).
- English slugs: `pills-linked-to-meningioma`, `depo-provera`, `desogestrel`, `androcur-cyproterone`, `lutenyl-nomegestrol`, `luteran-chlormadinone`, `visanne-dienogest`, `combined-pill`, `levothyroxine`. French: `liste-pilules-meningiome`, `depo-provera`, `desogestrel`, `androcur-cyproterone`, `lutenyl-nomegestrol`, `luteran-chlormadinone`, `visanne-dienogest`, `pilule-combinee`, `levothyroxine`.

- [ ] **Step 1: Add the keys to `config('hooli.topics.medicines')`** and run `php artisan test --filter=ContentTest`. Expected: FAIL (files missing).

- [ ] **Step 2: Write the eighteen pages.** The pill list carries everything the progestins guide says (read `resources/guides/{en,fr}/progestins-meningioma.md` and keep its facts and sources) plus desogestrel and Depo-Provera, as a table: medicine, brand names (France and elsewhere), what regulators found, what to ask. Desogestrel follows ANSM (December 2024 onwards: a very small risk, mostly over 45 or after more than five years, about one operated meningioma per 67,000 women exposed and one per 17,000 after five years; no excess with levonorgestrel; no routine MRI; gone about a year after stopping) and the EMA's 2026 label update; verify each figure on ansm.sante.fr before writing it. Depo-Provera (US searches): the EMA/FDA labelling, the US lawsuits stated as facts without legal advice. Every medicine page has the questions for the doctor and "don't stop on your own". `live: false`.

- [ ] **Step 3: Run all tests**: `php artisan test`. Expected: all pass.

- [ ] **Step 4: Commit**: "Write the medicine pages and the list of pills linked to meningioma, as drafts".

---

### Task 8: Ingredient pages, and the two guides that stay

**Files:**
- Create: `resources/topics/{en,fr}/ingredients/{phthalates,pfas,parabens,bpa,sunscreen-filters,oxybenzone,homosalate,octocrylene,octinoxate,4-mbc,triclosan,bha,siloxanes,lilial,resorcinol,nonylphenol,retinol}.md`
- Modify: `config/hooli.php` (`topics.ingredients` in that order), `resources/guides/{en,fr}/endocrine-disruptors.md`, `resources/guides/{en,fr}/cosmetic-ingredients.md`

**Interfaces:**
- kb ids: `phthalates` [banned-phthalates, diethyl-phthalate]; `pfas` [pfas]; `parabens` [propylparaben, butylparaben, banned-parabens]; `bpa` []; `sunscreen-filters` [benzophenone-3, homosalate, octocrylene, octinoxate, 4-mbc]; `oxybenzone` [benzophenone-3]; `homosalate` [homosalate]; `octocrylene` [octocrylene]; `octinoxate` [octinoxate]; `4-mbc` [4-mbc]; `triclosan` [triclosan, triclocarban]; `bha` [bha]; `siloxanes` [d4]; `lilial` [lilial]; `resorcinol` [resorcinol]; `nonylphenol` [nonylphenol]; `retinol` [vitamin-a].
- `level` (hub tag) is one of the levels of the page's kb ids; for a family it is the level of the substances still allowed (parabens: `know`); `bpa` has none.
- `aliases` for search: e.g. oxybenzone `[benzophenone-3, bp-3]`, siloxanes `[d4, cyclotetrasiloxane, cyclomethicone]`, lilial `[butylphenyl methylpropional]`, retinol `[vitamin a, retinyl palmitate]`, French plurals and accents (`parabène`, `phtalates`).

- [ ] **Step 1: Add the keys** and run `php artisan test --filter=ContentTest`. Expected: FAIL.

- [ ] **Step 2: Write the thirty-four pages.** English H2s from the searches ("What are phthalates?", "Phthalates list", "Where are phthalates found?", "Are phthalates banned in the EU?", "How to avoid them"); French from the French ones ("Liste des perturbateurs endocriniens", "Déodorant sans…", "Crème solaire…"). Facts from the kb and the EU texts it cites; verify each. `live: false`.

- [ ] **Step 3: The guides that stay.** In `endocrine-disruptors.md` (en, fr), where the text lists substances, link them to their ingredient pages and the hub (`/ingredients`, `/fr/ingredients`); keep it the answer to "what are endocrine disruptors". In `cosmetic-ingredients.md`, lead with how Hooli decides a level and what the evidence words mean (the facts card's words), and link each ingredient in its table to its page. Bump `updated`. `GuideTest`'s "leads only to pages that exist" must stay green: with drafts hidden the new links are plain text.

- [ ] **Step 4: Run all tests**: `php artisan test`. Expected: all pass.

- [ ] **Step 5: Commit**: "Write the ingredient pages, and point the guides to them, as drafts".

---

### Task 9: README, and the whole site checked

**Files:**
- Modify: `README.md`

- [ ] **Step 1: README.** Replace the pre-launch description (the app is live on both stores), languages (English and French; Estonian redirects), the topics (where they live, front matter, `live` and `HOOLI_SHOW_DRAFTS`, how to flip a page live after its check), `node scripts/export-kb.mjs` (when to run it), `python3 scripts/app-screens.py`, and the owner's to-do after deploying: submit `https://gethooli.app/sitemap.xml` in Google Search Console, then each time pages go live.

- [ ] **Step 2: Full check**: `php artisan test`, `npm run build`, `./vendor/bin/pint --test` if Pint is installed. Then with `HOOLI_SHOW_DRAFTS=false` open `/`, `/fr`, `/guides`, `/privacy`, `/et/juhendid/hormoonhairijad`: no link to a draft, no Estonian, the store button works at 390 px. With `HOOLI_SHOW_DRAFTS=true` open each hub and three pages of each kind in both languages.

- [ ] **Step 3: Commit**: "Say in the README what the site is now, and how a page goes live".
