# Hooli website: a new home page and pages that rank (EN + FR)

Date: 2026-12-09. Site: https://gethooli.app, this repo (Laravel 13, Blade, Tailwind 4, no JS framework).

## Why

Hooli is live on Google Play and the App Store. The site still reads like the pre-launch page: calm, text-heavy, no
real screens of the app. The owner wants two things:

1. A home page that looks far better and sells the app.
2. Google traffic, the way Run42 (`~/Herd/run42`) got ranked: many specific pages, each answering one search, built
   from the app's own data, in English and French, linked from each other.

## Who it's for

Women in English- and French-speaking countries, in two groups (agreed with the owner):

- **Worried about chemicals in everyday products**: phthalates, PFAS, parabens, BPA, sunscreen filters.
- **Living with a hormone condition or on a hormonal medicine**: PCOS (now PMOS), endometriosis, thyroid, meningioma,
  pregnancy, menopause; the pill, progestins, Depo-Provera, levothyroxine. These are the app's own situations
  (`src/kb/types.ts` in `~/MobileApps/hooli`).

## Search evidence

Google Trends, past 12 months to 2026-12-09, relative interest (the numbers only compare terms within one query):

- Worldwide, "pfas" draws about 30× "endocrine disruptors"; "pcos", "hormone balance", "clean beauty" and "bpa" are
  all bigger than "endocrine disruptors". Rising: phthalates, pfas, bpa. Top related: "what are endocrine disruptors",
  "endocrine disruptors list", "endocrine disruptors in water", "endocrine disruptors sunscreen".
- Phthalates: "phthalates free", "phthalates products", "phthalates list", "phthalates in food", "phthalates and
  parabens". PFAS (US): "pfas water", "pfas free", "what is pfas", "pfas filter".
- PCOS: "pcos symptoms", "what is pcos", "pcos diet", "insulin resistance pcos", "inositol", and breakouts for the new
  name ("pcos renamed pmos"). France: "sopk", "nouveau nom sopk", "smop". The rename is real: polyendocrine metabolic
  ovarian syndrome, announced 12 May 2026 (Monash, Endocrine Society, The Lancet), three-year transition to 2028.
- Meningioma, France: "méningiome pilule" leads; "liste pilule méningiome" +1,400%, "androcur méningiome" breakout,
  "desogestrel méningiome", "pilule desogestrel", "optimizette", "slinda". US: "depo provera lawsuit", "depo provera
  meningioma", "depo provera brain tumor".
- France: "yuka" is about 25× "perturbateurs endocriniens"; "perturbateurs endocriniens liste", "déodorant sans
  perturbateurs endocriniens", "yuka crème solaire".
- Estonia: next to no search volume on any of this. Polluted terms to avoid as targets: "parabens" (Portuguese
  "parabéns"), "yuka" (a robot mower).

## Goals

1. **Home page**, in the "mix" the owner approved (mockup: `.superpowers/brainstorm/*/content/home-mix.html`):
   - Hero from direction B: deep pine background, "The hormone scanner", a big serif headline ("Your home, scored for
     your hormones."), store badges, real app screens on a stage with a floating score card.
   - "Scan anything. Get a calm, clear answer.": four real scans with their scores (sun cream 40, milk chocolate 68,
     ibuprofen 100, my home 85).
   - The hub from direction C: a search box, then three columns, Ingredients / Conditions / Medicines, each linking its
     pages, then two lead guides (the meningioma pill list, the endocrine disruptors list).
   - "Why I built Hooli": the founder's story, kept from today's page, shortened.
   - A trust strip: every answer sourced (EU law, SCCS, EFSA, EMA, WHO: the sources the app
     cites), no health data leaves the phone.
   - The FAQ stays (with its FAQPage data), shorter.
2. **Topic pages** in the calm magazine style of direction C, three kinds, plus their hubs:
   - **Ingredients**: one page per searchable ingredient or family. The ingredients hub is the
     "endocrine disruptors list" (EN) / "liste des perturbateurs endocriniens" (FR).
   - **Medicines**: one page per medicine or family, and a lead page "Pills and progestins linked to meningioma: the
     list" / "Pilules et progestatifs liés au méningiome : la liste".
   - **Conditions**: PCOS/PMOS, endometriosis, thyroid, meningioma, pregnancy, menopause: what matters in products,
     food and medicines for each, linking the ingredient and medicine pages.
3. **English and French only.** Estonian comes off the site.
4. **SEO done properly** on every page (see Technical).

## Non-goals

- No change to the app. (Its Discover tab opens `/et/juhendid/...` for Estonian users, and its profile opens
  `/guides/cosmetic-ingredients-hormones`: both keep working, see Estonian below.)
- No Russian site, no blog engine or CMS, no accounts, no comments.
- No cookies and no trackers: the site's promise stays true. No analytics added.
- The waitlist code (`Subscriber`, `waitlist:*` commands) stays as it is; it is just no longer shown.
- Per-page share pictures: later. Every page uses its language's share picture for now.

## Anti-goals (would make this a failure even if it works)

- **Thin template pages.** These are health pages (Google treats them as "your money or your life"), and mass
  pages with swapped names are what its scaled-content policy demotes. Every page has its own written text, answers
  its own searches, and cites its sources.
- **Alarm.** Nothing red, no "toxic", no fear. Never tell anyone to stop a medicine: always "talk to your doctor".
- **Facts that disagree with the app.** A level, an EU rule or a source on the site must be the one the app shows.
- **Invented trust.** No ratings, download counts, testimonials or "medically reviewed" badges that aren't real.

## Approaches considered (for the topic pages)

- **A. A Markdown file per page**, like today's guides. Full control of the words, but the facts (levels, EU rules,
  sources) are retyped and drift from the app.
- **B. Pages generated from the app's data alone.** Fast and many, but thin: the anti-goal above.
- **C. Both (chosen).** Each page's words are a Markdown file per language; its facts come from an export of the
  app's knowledge base, as Run42 does with `scripts/export-training-data.mjs`. The owner handed over the how; this is
  the builder's call, and Run42 shows it works.

## The design

### The facts: an export of the app's knowledge base

`scripts/export-kb.mjs` (node, same pattern as Run42's): compiles `~/MobileApps/hooli/src/kb/substances.ts`,
`medicines.ts` and `hormones.ts` and writes `resources/data/kb.json`, committed. Re-run when the app's kb changes.
It carries, per substance: id, the names it matches (INCI and synonyms), role, level (`fine`/`know`/`swap`), why,
for-you notes per situation, hormones studied with the evidence (`lab`/`animal`/`human`), sources. Per medicine: id,
names, family, what to know, the questions for the doctor, sources. The app's texts are `en`/`et`/`ru`: the site
uses the English facts on English pages; French pages give the same facts in French, written in their Markdown file
(the export has no French), and a test checks that each French page names the same level and the same sources.

### The pages

A topic is a Markdown file per language, `resources/topics/{locale}/{kind}/{key}.md`, `kind` one of `ingredients`,
`medicines`, `conditions`. Front matter: `slug`, `title` (the H1, phrased as the search), `seo_title`, `description`,
`short`, `points` (key points shown first), `kb` (the kb ids the page covers, none for a page without kb facts, such
as BPA), `related` (keys of other topics), `faq` (question/answer pairs), `published`, `updated`. A `Topic` class
reads them like `App\Guide` does today, and the existing guides keep working as they are.

URLs (French slugs in French; the folder names are the builder's call within this):

| | English | French |
|---|---|---|
| Ingredients hub | `/ingredients` | `/fr/ingredients` |
| An ingredient | `/ingredients/phthalates` | `/fr/ingredients/phtalates` |
| Medicines hub | `/medicines` | `/fr/medicaments` |
| A medicine | `/medicines/depo-provera` | `/fr/medicaments/desogestrel` |
| Conditions hub | `/conditions` | `/fr/sante` |
| A condition | `/conditions/pcos-pmos` | `/fr/sante/sopk-smop` |
| Guides (unchanged) | `/guides/...` | `/fr/guides/...` |

A topic page (direction C): breadcrumbs; the H1; the key points; a facts card from the kb (Hooli's level tag, role,
hormones studied and how strong the evidence is, the EU rule, where it's found); the text, with H2s that answer the
related searches ("What are phthalates?", "Phthalates list", "Where are they found?", "Are they banned in the EU?",
"How to avoid them"); the FAQ; the sources; related pages; an app card with a real screenshot and the store badges.
Medicine pages carry the questions for the doctor and the line "don't stop on your own". Condition pages say what
Hooli changes for that situation, with the app's own wording.

### Which pages, in order of search demand

1. Conditions: PCOS/PMOS, meningioma, endometriosis, thyroid, pregnancy, menopause.
2. Medicines: the meningioma pill list (lead page), Depo-Provera (medroxyprogesterone), desogestrel, Androcur
   (cyproterone), Lutényl (nomegestrol), Lutéran (chlormadinone), Visanne (dienogest), the combined pill,
   levothyroxine. Desogestrel is not in the app's kb: its page has no facts card, and adding it to the app is a
   separate task for the owner.
3. Ingredients: phthalates, PFAS, parabens (propyl-, butyl-, the banned ones), BPA (no kb facts: it lives in
   packaging, not on labels), sunscreen filters (a page linking oxybenzone/benzophenone-3, homosalate, octocrylene,
   octinoxate, 4-MBC, each with its own page), triclosan and triclocarban, BHA, D4 (siloxanes), lilial, resorcinol,
   nonylphenol, vitamin A in cosmetics.
4. Later (not in this work): soy, liquorice, caffeine, iodine, biotin, calcium and iron, St John's wort, as
   "with your thyroid / your pill" pages.

Each page is written in English and French, about 700–1,200 words, every fact traced to a source in the kb or in
the page's sources list.

### Going live: each page once checked (owner's decision)

Health content is read by a qualified person before it goes live. So each topic, in each language, has `live: true`
in its front matter once it has been checked; the owner flips it. Until then the page is a draft:

- In production a draft answers 404 and appears nowhere: not in the hubs, the home page, the search index, the
  related links of other pages, or the sitemap. Locally (`APP_ENV=local`) it renders with a "Draft" banner, so it can
  be read and reviewed.
- The new home page, the header and footer, and the English/French switch go live right away, with no topic live.
  The home's hub shows live pages only: a column with none is hidden, and the guides always show. Hubs with no live
  page answer 404 and are left out of the menus until they have one.
- The progestins guide stays where it is until the meningioma pill list page goes live; its 301 switches on with it.
- An optional `reviewed_by` (name and qualification) shows on the page and in the JSON-LD (`reviewedBy`) only when
  filled. Nothing says "reviewed" otherwise.

### Desogestrel: the site goes first (owner's decision)

The app's medicine notes don't know desogestrel: today it scores a desogestrel pill 100, "No concern". The owner
chose to publish the site's desogestrel page and its place on the meningioma pill list without waiting for the app,
and to update the app later. This is the one accepted exception to "facts that disagree with the app" until then.
The page follows ANSM (December 2024 onwards: a very small risk, mostly over 45 or after more than five years, gone
about a year after stopping; no routine MRI) and the EMA's 2026 label update; it has no kb facts card.

### The three existing guides (builder's call, made to keep pages from competing)

The new pages chase some of the same searches, and two pages on one search compete in Google. So:

- `/guides/progestins-meningioma` (and `/fr/guides/progestatifs-meningiome`) **becomes** the meningioma pill list
  lead page: rewritten, extended (desogestrel, Depo-Provera, the 2024–2026 findings), at the medicines URL; the old
  addresses 301 to it, so the app's links keep working. The meningioma condition page is about living with or after a
  meningioma and links to the list instead of repeating it.
- `/guides/endocrine-disruptors` **stays**, as the answer to "what are endocrine disruptors" (what they are, why
  timing matters, simple habits). Where it lists substances, it links to the ingredients hub, which answers
  "endocrine disruptors list".
- `/guides/cosmetic-ingredients-hormones` **stays** (the app opens it as "how Hooli rates ingredients"), reframed
  around that: how Hooli decides a level, what the evidence words mean. Its table links each ingredient to its page.
- From now on the site's pages are the reference the app's kb follows (its comments say "change them together"); the
  kb export keeps the facts in step.

### Search on the site

The hub search box filters a small index of every topic (title, short, the kb names and synonyms, so "oxybenzone"
finds benzophenone-3) in `resources/js/app.js`. Without JavaScript the box is hidden and the hub columns do the work.
No server search.

### Header and footer

Header: logo, Ingredients, Conditions, Medicines, Guides, EN/FR, and "Get the app": on an iPhone it goes to the App
Store, on Android to Google Play, on a computer to the page's badges. Footer: the three hubs' main pages, guides,
language, privacy, the medical-information note, the store trademark lines.

### Look

Tokens stay (`resources/css/app.css`: shell, cream, mist, sage, pine, blush, clay; Newsreader for headings, Figtree
for text). The hero uses the pine radial gradient of the mockup; the house outline is an SVG. App screens are the
real ones from `~/MobileApps/hooli/marketing` (home 85, sun cream 40, milk chocolate 68, ibuprofen 100), converted to
WebP at 1× and 2× with width and height set; the hero's screen is preloaded. The hero's scan animation of today
(`partials/phone-scan`) goes.

### English and French only

- `config('hooli.locales')` keeps `en` and `fr`; `lang/et.json`, `resources/guides/et/` and `public/images/og-et.jpg`
  are removed.
- 301 redirects: `/et` → `/`, `/et/juhendid` → `/guides`, `/et/juhendid/{slug}` → the same guide in English (by its
  key), anything else under `/et/` → `/`.
- Except the privacy policy (owner's decision, 2026-12-09): `/et/privaatsus` stays in Estonian for the app's Estonian
  users, as a plain page outside the site's languages (no hreflang, not in the sitemap, no site menu).
- hreflang: `en`, `fr`, `x-default` (English).

### Technical SEO, every page

Unique `<title>` and description; canonical; hreflang pairs; Open Graph; JSON-LD: `Article` (publisher Hooli,
`datePublished`/`dateModified`), `BreadcrumbList`, `FAQPage` where there is a FAQ; the home keeps `Organization`,
`WebSite`, and adds `MobileApplication` with both store links (no rating). `/sitemap.xml` lists every page with its
translations and `lastmod`. Every topic is linked from its hub, from the home's hub section, and from at least two
other topics. Fast: no new JS beyond the search filter and the store button, fonts served by the site, images sized.

### Words

All page chrome through `__()`, translated in `lang/fr.json`; the existing test that fails on untranslated French
words covers the new pages. README updated: the app is live, the site has topics, how to export the kb.

## Testing

Feature tests: every topic and hub renders in `en` and `fr` (200 when live; locally, drafts too, with the banner;
its H1, canonical, hreflang, valid JSON-LD); a draft answers 404 in production and is linked from nowhere; no
untranslated French; the sitemap lists every live page and no draft; the Estonian redirects (301, right target); a
French topic names the same level and sources as the kb; every `related` key exists; the home links every live
topic.

## Left to the builder

Folder names within the URL table; exact copy of the home page (the mockup's is the starting point, in the site's
voice: plain words, calm, short sentences); the layout details of the topic template; the search index's shape;
how the kb export compiles TypeScript.
