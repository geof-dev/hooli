<?php

namespace App;

/**
 * Links in a page's text (a guide, a topic, a hub) to the site's own topics and hubs, which may not be out yet. A link
 * to one a reader can't open becomes its words alone, so the text reads the same and never leads to a 404; it
 * becomes a link again the day its page goes live.
 */
final class Links
{
    public static function withoutDrafts(string $html): string
    {
        return preg_replace_callback(
            '/<a\s(?:[^>]*?\s)?href="(\/[^"?#]*)[^"]*"[^>]*>(.*?)<\/a>/s',
            fn (array $link) => self::closed(rtrim($link[1], '/')) ? $link[2] : $link[0],
            $html,
        );
    }

    /** Whether a path is a hub, or a page under one, that a reader can't open. Every other path is left alone. */
    private static function closed(string $path): bool
    {
        foreach (array_keys(config('hooli.locales')) as $locale) {
            foreach (array_keys(config('hooli.topics')) as $kind) {
                $hub = parse_url(localized_route($kind, locale: $locale), PHP_URL_PATH);
                if ($path === $hub) {
                    return ! Hub::get($kind, $locale)->visible();
                }
                if (str_starts_with($path, "$hub/") && ! str_contains($slug = substr($path, strlen($hub) + 1), '/')) {
                    return Topic::find($kind, $locale, $slug) === null;
                }
            }
        }

        return false;
    }
}
