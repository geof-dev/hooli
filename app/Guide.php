<?php

namespace App;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A guide: a long read on one question, written once per language in resources/guides/{locale}/{key}.md. Its front
 * matter gives the address, the titles, the description search engines show, and the key points; the same key in
 * another language is the same guide, translated. The order and the list live in config/hooli.php, and so do the
 * guides a topic replaces: once it's out in a language, that language's guide leaves the lists and its address leads
 * to the topic.
 */
final class Guide
{
    /** @var array<string, self> */
    private static array $read = [];

    /**
     * @param  string  $seoTitle  the title search engines show, where there is less room
     * @param  list<string>  $points  the key points, shown before the text
     * @param  array<string, string>  $contents  the text's sections, by the id of their heading
     */
    public function __construct(
        public readonly string $key,
        public readonly string $locale,
        public readonly string $slug,
        public readonly string $title,
        public readonly string $seoTitle,
        public readonly string $short,
        public readonly string $description,
        public readonly array $points,
        public readonly Carbon $published,
        public readonly Carbon $updated,
        public readonly string $html,
        public readonly array $contents,
        public readonly int $minutes,
    ) {}

    /** @return Collection<int, self> the guides of a language, but those a topic has replaced */
    public static function all(string $locale): Collection
    {
        return self::written($locale)->filter(fn (self $guide) => $guide->replacement() === null)->values();
    }

    /** The guide at an address, even one a topic has replaced, so the address can lead to it. */
    public static function find(string $locale, string $slug): ?self
    {
        return self::written($locale)->firstWhere('slug', $slug);
    }

    public static function get(string $key, string $locale): self
    {
        return self::$read["$locale/$key"] ??= self::read($key, $locale);
    }

    /** @return Collection<string, self> this guide in every language it still stands in, by locale */
    public function translations(): Collection
    {
        return collect(config('hooli.locales'))
            ->map(fn (array $language, string $locale) => self::get($this->key, $locale))
            ->filter(fn (self $guide) => $guide->replacement() === null);
    }

    /**
     * Where this guide's address leads, once the topic that replaces it (config hooli.replaced_guides) is out in the
     * guide's language: to that topic. Until then, null: the guide stays, since nothing else says what it says.
     */
    public function replacement(): ?string
    {
        $replacedBy = config('hooli.replaced_guides')[$this->key] ?? null;
        if ($replacedBy === null) {
            return null;
        }

        [$kind, $key] = explode('/', $replacedBy);

        return Topic::all($this->locale, $kind)->firstWhere('key', $key)?->url();
    }

    public function url(): string
    {
        return localized_route('guide', ['slug' => $this->slug], $this->locale);
    }

    /** @return Collection<int, self> every guide written in a language, in the order of the config */
    private static function written(string $locale): Collection
    {
        return collect(config('hooli.guides'))->map(fn (string $key) => self::get($key, $locale));
    }

    private static function read(string $key, string $locale): self
    {
        ['meta' => $meta, 'html' => $html, 'contents' => $contents, 'minutes' => $minutes] = Markdown::read(resource_path("guides/$locale/$key.md"));

        return new self(
            key: $key,
            locale: $locale,
            slug: $meta['slug'],
            title: $meta['title'],
            seoTitle: $meta['seo_title'] ?? $meta['title'].' | Hooli',
            short: $meta['short'],
            description: $meta['description'],
            points: $meta['points'],
            published: Carbon::parse($meta['published']),
            updated: Carbon::parse($meta['updated']),
            html: $html,
            contents: $contents,
            minutes: $minutes,
        );
    }
}
