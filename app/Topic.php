<?php

namespace App;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

/**
 * A topic: the page on one ingredient, medicine or condition (its kind), written once per language in
 * {topics_path}/{locale}/{kind}/{key}.md. Its front matter gives the address, the titles, the key points, the app's
 * notes it shows (kb ids), the FAQ and the pages it leads to; the same key in another language is the same topic,
 * translated. A topic is a draft until its front matter says `live: true`: a draft is visible only where drafts are
 * shown (locally), and everywhere else answers 404 and is linked from nowhere. The list lives in config/hooli.php.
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
     * @param  array<string, array<string, mixed>>  $translatedFacts  on a page not in English, those notes in its language, by kb id
     * @param  list<string>  $related  the topics this one leads to, as kind/key
     * @param  list<array{q: string, a: string}>  $faq
     * @param  array{name: string, title: string}|null  $reviewedBy  the health professional who checked the page, if one has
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
        public readonly array $translatedFacts,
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
     * The app's notes on each kb id of this page, for its facts card, with the id and its type (substance or
     * medicine): a substance's level, role, why, hormones and sources, a medicine's tone, family, summary, tips,
     * questions and sources. The app writes them in English; on a page in another language, its own `facts` give
     * the words, and the app only what needs none (the level, the hormones, the sources).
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
            $facts[] = ['id' => $id, 'type' => $type]
                + ($this->translatedFacts[$id] ?? [])
                + ($this->locale === 'en' ? $fact : Arr::except($fact, self::WORDS));
        }

        return $facts;
    }

    private static function read(string $path, string $kind, string $key, string $locale): self
    {
        $environment = new Environment;
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);
        $environment->addExtension(new FrontMatterExtension);
        $rendered = (new MarkdownConverter($environment))->convert(file_get_contents($path));
        $meta = $rendered->getFrontMatter();

        // Each section's heading gets an id, so the contents can link to it.
        $contents = [];
        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/s', function (array $match) use (&$contents) {
            $heading = html_entity_decode(strip_tags($match[1]));
            $id = Str::slug($heading);
            $contents[$id] = $heading;

            return '<h2 id="'.$id.'">'.$match[1].'</h2>';
        }, $rendered->getContent());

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
            translatedFacts: $meta['facts'] ?? [],
            related: $meta['related'] ?? [],
            faq: $meta['faq'] ?? [],
            reviewedBy: $meta['reviewed_by'] ?? null,
            live: $meta['live'] ?? false,
            published: Carbon::parse($meta['published']),
            updated: Carbon::parse($meta['updated']),
            html: $html,
            contents: $contents,
            // At about 200 words a minute, an unhurried reading pace.
            minutes: max(1, (int) round(count(preg_split('/\s+/u', strip_tags($html), flags: PREG_SPLIT_NO_EMPTY)) / 200)),
        );
    }
}
