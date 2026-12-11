<?php

namespace App;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\Strong;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\FrontMatter\Output\RenderedContentWithFrontMatter;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\AbstractInline;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * A short read in the app's Discover, in a folder of {articles_path}/{key}: article.yaml holds what is the same in
 * every language, and en.md, fr.md, ru.md and et.md its words. The app draws it in its own type, so its text is given as
 * blocks, never as HTML. The order and the list live in config/hooli.php. It is a draft until its article.yaml says
 * `live: true`, shown only where drafts are (Topic::showDrafts).
 */
final class Article
{
    /** @var array<string, self> by path, so the tests' own articles never mix with the real ones */
    private static array $read = [];

    /**
     * @param  string  $section  the shelf Discover files it under: bathroom, food, home or medicine
     * @param  list<string>  $for  the app's flags it matters most to (pcos, levothyroxine): the phone puts it first for them
     * @param  list<string>  $hormones  the hormones it is about, by the app's names
     * @param  list<array<string, mixed>>  $blocks
     * @param  list<string>  $sources
     */
    public function __construct(
        public readonly string $key,
        public readonly string $section,
        public readonly array $for,
        public readonly array $hormones,
        public readonly string $title,
        public readonly string $lead,
        public readonly array $blocks,
        public readonly array $sources,
        public readonly Carbon $published,
        public readonly bool $live,
    ) {}

    /** @return Collection<int, self> the articles the app can show, in the order of the config */
    public static function all(string $locale): Collection
    {
        return collect(config('hooli.articles'))
            ->map(fn (string $key) => self::get($key, $locale))
            ->filter(fn (self $article) => $article->visible())
            ->values();
    }

    public static function get(string $key, string $locale): self
    {
        $path = config('hooli.articles_path')."/$key";

        return self::$read["$path/$locale"] ??= self::read($path, $key, $locale);
    }

    public function visible(): bool
    {
        return $this->live || Topic::showDrafts();
    }

    /** @return array<string, mixed> */
    public function toApp(): array
    {
        return [
            'id' => $this->key,
            'section' => $this->section,
            'for' => $this->for,
            'hormones' => $this->hormones,
            'title' => $this->title,
            'lead' => $this->lead,
            'image' => $this->picture(),
            'thumb' => $this->picture('-small'),
            'minutes' => $this->minutes(),
            'published' => $this->published->toDateString(),
            'blocks' => $this->blocks,
            'sources' => $this->sources,
        ];
    }

    /**
     * A text in Markdown as blocks: a heading, a text, a list or a note (written as a quote). A text's words come in
     * spans, strong or not; links keep only their words, since the app can't follow them.
     *
     * @return list<array<string, mixed>>
     */
    public static function blocks(string $markdown): array
    {
        return self::parse($markdown)['blocks'];
    }

    /** The address of its picture, which changes with the picture so that no phone keeps an old one. */
    private function picture(string $size = ''): string
    {
        $file = "images/articles/$this->key$size.jpg";
        $version = is_file(public_path($file)) ? '?v='.substr(md5_file(public_path($file)), 0, 8) : '';

        return asset($file).$version;
    }

    private function minutes(): int
    {
        $words = collect($this->blocks)->dot()
            ->filter(fn (mixed $value, string $key) => str_ends_with($key, 'text'))
            ->sum(fn (string $text) => count(preg_split('/\s+/u', $text, flags: PREG_SPLIT_NO_EMPTY)));

        return max(1, (int) round($words / 200));
    }

    private static function read(string $path, string $key, string $locale): self
    {
        $article = Yaml::parseFile("$path/article.yaml");
        ['meta' => $meta, 'blocks' => $blocks] = self::parse(file_get_contents("$path/$locale.md"));

        return new self(
            key: $key,
            section: $article['section'],
            for: $article['for'],
            hormones: $article['hormones'],
            title: $meta['title'],
            lead: $meta['lead'],
            blocks: $blocks,
            sources: $article['sources'],
            published: Carbon::parse($article['published']),
            live: $article['live'] ?? false,
        );
    }

    /**
     * Parsed once and kept under its own words, as Markdown::read does: raise the number to change how.
     *
     * @return array{meta: array<string, mixed>, blocks: list<array<string, mixed>>}
     */
    private static function parse(string $source): array
    {
        return rescue(
            fn () => Cache::store('file')->rememberForever('article:1:'.md5($source), fn () => self::parseNow($source)),
            fn () => self::parseNow($source),
        );
    }

    /** @return array{meta: array<string, mixed>, blocks: list<array<string, mixed>>} */
    private static function parseNow(string $source): array
    {
        $environment = new Environment;
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new FrontMatterExtension);
        $rendered = (new MarkdownConverter($environment))->convert($source);

        $blocks = [];
        foreach ($rendered->getDocument()->children() as $node) {
            $blocks[] = match (true) {
                $node instanceof Heading => ['type' => 'heading', 'text' => implode('', array_column(self::spans($node), 'text'))],
                $node instanceof Paragraph => ['type' => 'text', 'spans' => self::spans($node)],
                $node instanceof BlockQuote => ['type' => 'note', 'spans' => self::spans($node)],
                $node instanceof ListBlock => ['type' => 'list', 'items' => array_map(self::spans(...), [...$node->children()])],
                default => null,
            };
        }

        return [
            'meta' => $rendered instanceof RenderedContentWithFrontMatter ? $rendered->getFrontMatter() : [],
            'blocks' => array_values(array_filter($blocks)),
        ];
    }

    /** @return list<array{text: string, strong: bool}> the words under a node, those beside each other of the same weight together */
    private static function spans(Node $node): array
    {
        $spans = [];
        $add = function (Node $node, bool $strong) use (&$add, &$spans) {
            foreach ($node->children() as $child) {
                if ($child instanceof AbstractInline && ($child instanceof Newline || $child instanceof StringContainerInterface)) {
                    $text = $child instanceof Newline ? ' ' : $child->getLiteral();
                    $last = count($spans) - 1;
                    if ($last >= 0 && $spans[$last]['strong'] === $strong) {
                        $spans[$last]['text'] .= $text;
                    } else {
                        $spans[] = ['text' => $text, 'strong' => $strong];
                    }
                } else {
                    $add($child, $strong || $child instanceof Strong);
                }
            }
        };
        $add($node, false);

        return $spans;
    }
}
