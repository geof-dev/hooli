<?php

namespace App;

/**
 * Links in a page's text (a guide, a topic, a hub) to the site's own topics and hubs, which may not be out yet. A link
 * to one a reader can't open becomes its words alone, so the text reads the same and never leads to a 404; it
 * becomes a link again the day its page goes live. A link to a guide a topic has replaced leads where the guide's
 * address now leads (Guide::replacement()), so the text never sends a reader through a redirect; while the guide
 * stays, the link stays as written.
 */
final class Links
{
    public static function withoutDrafts(string $html): string
    {
        return preg_replace_callback(
            '/<a\s(?:[^>]*?\s)?href="(?<href>(?<path>\/[^"?#]*)[^"]*)"[^>]*>(?<text>.*?)<\/a>/s',
            function (array $link) {
                $path = rtrim($link['path'], '/');
                if (self::closed($path)) {
                    return $link['text'];
                }
                $moved = self::moved($path);

                return $moved === null ? $link[0] : str_replace('href="'.$link['href'].'"', 'href="'.$moved.'"', $link[0]);
            },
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

    /** Where a path to a guide a topic has replaced now leads, as a path; null for any other path, and for a guide that stays. */
    private static function moved(string $path): ?string
    {
        foreach (array_keys(config('hooli.locales')) as $locale) {
            $guides = parse_url(localized_route('guides', locale: $locale), PHP_URL_PATH);
            if (str_starts_with($path, "$guides/") && ($guide = Guide::find($locale, substr($path, strlen($guides) + 1)))) {
                $replacement = $guide->replacement();

                return $replacement === null ? null : (parse_url($replacement, PHP_URL_PATH) ?: '/');
            }
        }

        return null;
    }
}
