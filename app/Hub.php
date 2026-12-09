<?php

namespace App;

use Illuminate\Support\Collection;

/**
 * A hub: the page that lists the topics of one kind (ingredients, medicines or conditions), with its own words,
 * written once per language in {topics_path}/{locale}/{kind}.md: the title, the title search engines show, the
 * description and a short intro. A hub is open while one of its topics is visible, and answers 404 otherwise.
 */
final class Hub
{
    /** @var array<string, self> by file path, so the tests' own hubs never mix with the site's */
    private static array $read = [];

    /** @param  string  $name  what the menus and breadcrumbs call the hub */
    public function __construct(
        public readonly string $kind,
        public readonly string $locale,
        public readonly string $name,
        public readonly string $title,
        public readonly string $seoTitle,
        public readonly string $description,
        public readonly string $html,
    ) {}

    /** @return Collection<int, self> the hubs open in a language, in the order of the config: what the menus list */
    public static function all(string $locale): Collection
    {
        return collect(config('hooli.topics'))->keys()
            ->map(fn (string $kind) => self::get($kind, $locale))
            ->filter(fn (self $hub) => $hub->visible())
            ->values();
    }

    public static function get(string $kind, string $locale): self
    {
        $path = config('hooli.topics_path')."/$locale/$kind.md";

        return self::$read[$path] ??= self::read($path, $kind, $locale);
    }

    /** What the site calls each kind of topic, in the language given: the one place it says so. */
    public static function name(string $kind, ?string $locale = null): string
    {
        return match ($kind) {
            'ingredients' => __('Ingredients', locale: $locale),
            'medicines' => __('Medicines', locale: $locale),
            'conditions' => __('Conditions', locale: $locale),
        };
    }

    /** @return Collection<int, Topic> the topics a reader can open, in the order of the config */
    public function topics(): Collection
    {
        return Topic::all($this->locale, $this->kind);
    }

    public function visible(): bool
    {
        return $this->topics()->isNotEmpty();
    }

    public function url(): string
    {
        return localized_route($this->kind, locale: $this->locale);
    }

    /** @return Collection<string, self> this hub in every language it is open in, by locale */
    public function translations(): Collection
    {
        return collect(config('hooli.locales'))
            ->map(fn (array $language, string $locale) => self::get($this->kind, $locale))
            ->filter(fn (self $hub) => $hub->visible());
    }

    private static function read(string $path, string $kind, string $locale): self
    {
        ['meta' => $meta, 'html' => $html] = Markdown::read($path);

        return new self(
            kind: $kind,
            locale: $locale,
            name: self::name($kind, $locale),
            title: $meta['title'],
            seoTitle: $meta['seo_title'],
            description: $meta['description'],
            html: $html,
        );
    }
}
