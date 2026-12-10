<?php

namespace App;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A topic: the page on one ingredient, medicine or condition (its kind), written once per language in
 * {topics_path}/{locale}/{kind}/{key}.md. Its front matter gives the address, the titles, the key points, the app's
 * notes it shows (kb ids), the FAQ and the pages it leads to; the same key in another language is the same topic,
 * translated. A topic is a draft until its front matter says `live: true`: a draft is visible only where drafts are
 * shown (HOOLI_SHOW_DRAFTS), and everywhere else answers 404 and is linked from nowhere. The list lives in
 * config/hooli.php.
 */
final class Topic
{
    // The app's notes are in English: on a page in another language, the page's own words replace these.
    private const WORDS = ['role', 'why', 'forYou', 'family', 'summary', 'tips', 'questions'];

    /** @var array<string, self|null> by file path, so the tests' own topics never mix with the site's */
    private static array $read = [];

    /**
     * @param  string|null  $level  the tag the hub shows for an ingredient: fine, know or swap
     * @param  list<string>  $points  the key points, shown before the text
     * @param  list<string>  $kb  the ids of the app's notes this page shows (App\Kb), in its facts card
     * @param  array<string, string>  $labels  what the facts card calls each kb id, in the page's language (the app's names are for matching labels, not for reading)
     * @param  array<string, array<string, mixed>>  $translatedFacts  on a page not in English, those notes in its language, by kb id
     * @param  list<string>  $aliases  other names a reader may search the page by, besides its titles and the app's names
     * @param  list<string>  $related  the topics this one leads to, as kind/key
     * @param  list<array{q: string, a: string}>  $faq
     * @param  array{name: string, title: string, date?: string}|null  $reviewedBy  the health professional who checked the page, if one has, and the day they did (YYYY-MM-DD), if given
     * @param  array<string, string>  $contents  the text's sections, by the id of their heading
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $key,
        public readonly string $locale,
        public readonly string $slug,
        public readonly string $title,
        public readonly string $seoTitle,
        public readonly string $short,
        public readonly string $description,
        public readonly ?string $level,
        public readonly array $points,
        public readonly array $kb,
        public readonly array $labels,
        public readonly array $translatedFacts,
        public readonly array $aliases,
        public readonly array $related,
        public readonly array $faq,
        public readonly ?array $reviewedBy,
        public readonly bool $live,
        public readonly Carbon $published,
        public readonly Carbon $updated,
        public readonly string $html,
        public readonly array $contents,
        public readonly int $minutes,
    ) {}

    /** @return Collection<int, self> the visible topics of one kind, or of all, in the order of the config */
    public static function all(string $locale, ?string $kind = null): Collection
    {
        $topics = config('hooli.topics');

        return collect($kind === null ? $topics : Arr::only($topics, $kind))
            ->flatMap(fn (array $keys, string $kind) => array_map(fn (string $key) => self::get($kind, $key, $locale), $keys))
            ->filter(fn (?self $topic) => $topic?->visible())
            ->values();
    }

    /**
     * What the search box looks through: every visible topic of a language, with its title, short title, address and
     * kind, and its terms: the titles, the page's names for its ingredients or medicines, the app's names for them and
     * the page's aliases, in lower-case ASCII, so a search finds them with or without accents and capitals. The app's
     * names hold Estonian and Russian words too: they are for finding a page, never shown.
     *
     * @return list<array{title: string, short: string, url: string, kind: string, terms: string}>
     */
    public static function searchIndex(string $locale): array
    {
        return self::all($locale)->map(fn (self $topic) => [
            'title' => $topic->title,
            'short' => $topic->short,
            'url' => $topic->url(),
            'kind' => $topic->kind,
            'terms' => collect([$topic->title, $topic->short, ...array_values($topic->labels), ...$topic->aliases])
                ->merge(collect($topic->kb)->flatMap(fn (string $id) => (Kb::substance($id) ?? Kb::medicine($id))['names'] ?? []))
                ->map(fn (string $term) => Str::lower(Str::ascii($term)))
                ->unique()
                ->implode(' '),
        ])->all();
    }

    public static function find(string $kind, string $locale, string $slug): ?self
    {
        return self::all($locale, $kind)->firstWhere('slug', $slug);
    }

    /** The topic as written, draft or not; null when it isn't written in that language. */
    public static function get(string $kind, string $key, string $locale): ?self
    {
        $path = config('hooli.topics_path')."/$locale/$kind/$key.md";

        return self::$read[$path] ??= is_file($path) ? self::read($path, $kind, $key, $locale) : null;
    }

    public static function showDrafts(): bool
    {
        return (bool) config('hooli.show_drafts');
    }

    public function visible(): bool
    {
        return $this->live || self::showDrafts();
    }

    public function url(): string
    {
        return localized_route("$this->kind.show", ['slug' => $this->slug], $this->locale);
    }

    /** @return Collection<string, self> this topic in every language it is visible in, by locale */
    public function translations(): Collection
    {
        return collect(config('hooli.locales'))
            ->map(fn (array $language, string $locale) => self::get($this->kind, $this->key, $locale))
            ->filter(fn (?self $topic) => $topic?->visible());
    }

    /** @return Collection<int, self> the topics this one leads to, those a reader can open */
    public function related(): Collection
    {
        $visible = self::all($this->locale)->keyBy(fn (self $topic) => "$topic->kind/$topic->key");

        return collect($this->related)->map(fn (string $ref) => $visible->get($ref))->filter()->values();
    }

    /**
     * The app's notes on each kb id of this page, for its facts card, with the id, its type (substance or medicine)
     * and its label (the page's `labels`, or the page's short title when it has none): a substance's level, role,
     * why, hormones and sources, a medicine's tone, family, summary, tips, questions and sources. The app writes them
     * in English; on a page in another language, its own `facts` give the words, and the app only what needs none
     * (the level, the hormones, the sources).
     *
     * @return list<array<string, mixed>>
     */
    public function facts(): array
    {
        $facts = [];
        foreach ($this->kb as $id) {
            $fact = Kb::substance($id);
            $type = $fact === null ? 'medicine' : 'substance';
            $fact ??= Kb::medicine($id);
            // An id the app doesn't know shows nothing; the content tests catch it before a page goes live.
            if ($fact === null) {
                continue;
            }
            $facts[] = ['id' => $id, 'type' => $type, 'label' => $this->labels[$id] ?? $this->short]
                + ($this->translatedFacts[$id] ?? [])
                + ($this->locale === 'en' ? $fact : Arr::except($fact, self::WORDS));
        }

        return $facts;
    }

    private static function read(string $path, string $kind, string $key, string $locale): self
    {
        ['meta' => $meta, 'html' => $html, 'contents' => $contents, 'minutes' => $minutes] = Markdown::read($path);

        return new self(
            kind: $kind,
            key: $key,
            locale: $locale,
            slug: $meta['slug'],
            title: $meta['title'],
            seoTitle: $meta['seo_title'],
            short: $meta['short'],
            description: $meta['description'],
            level: $meta['level'] ?? null,
            points: $meta['points'],
            kb: $meta['kb'] ?? [],
            labels: $meta['labels'] ?? [],
            translatedFacts: $meta['facts'] ?? [],
            aliases: $meta['aliases'] ?? [],
            related: $meta['related'] ?? [],
            faq: $meta['faq'] ?? [],
            reviewedBy: $meta['reviewed_by'] ?? null,
            live: $meta['live'] ?? false,
            published: Carbon::parse($meta['published']),
            updated: Carbon::parse($meta['updated']),
            html: $html,
            contents: $contents,
            minutes: $minutes,
        );
    }
}
