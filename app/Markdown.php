<?php

namespace App;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

/**
 * A page written in Markdown with front matter, as the guides and the topics are: its front matter, its HTML, its
 * sections, and how long it takes to read.
 */
final class Markdown
{
    /**
     * The page in a file. Every page of the site lists others, so each reads them all, and parsing them all takes
     * longer than everything else it does: so each is parsed once, and kept in the file cache, which needs no
     * database. It is kept under a key made of its own words: a file that changes is parsed afresh, with nothing to
     * clear. To change how pages are parsed, raise the number in the key. When nothing can be kept there, the page is
     * parsed all the same, and the log says why.
     *
     * @return array{meta: array<string, mixed>, html: string, contents: array<string, string>, minutes: int}
     */
    public static function read(string $path): array
    {
        $source = file_get_contents($path);

        return rescue(
            fn () => Cache::store('file')->rememberForever('markdown:1:'.md5($source), fn () => self::parse($source)),
            fn () => self::parse($source),
        );
    }

    /** @return array{meta: array<string, mixed>, html: string, contents: array<string, string>, minutes: int} */
    private static function parse(string $source): array
    {
        $environment = new Environment;
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);
        $environment->addExtension(new FrontMatterExtension);
        $rendered = (new MarkdownConverter($environment))->convert($source);

        // Each section's heading gets an id, so the contents can link to it.
        $contents = [];
        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/s', function (array $match) use (&$contents) {
            $heading = html_entity_decode(strip_tags($match[1]));
            $id = Str::slug($heading);
            $contents[$id] = $heading;

            return '<h2 id="'.$id.'">'.$match[1].'</h2>';
        }, $rendered->getContent());

        return [
            'meta' => $rendered->getFrontMatter(),
            'html' => $html,
            'contents' => $contents,
            // At about 200 words a minute, an unhurried reading pace.
            'minutes' => max(1, (int) round(count(preg_split('/\s+/u', strip_tags($html), flags: PREG_SPLIT_NO_EMPTY)) / 200)),
        ];
    }
}
