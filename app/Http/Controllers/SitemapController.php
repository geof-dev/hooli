<?php

namespace App\Http\Controllers;

use App\Guide;
use App\Hub;
use App\Topic;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * Every page a reader can open, each with its translations and the day it last changed when it says: the pages of
 * every language, the guides and topics in the languages they are out in, and the hubs in the languages they open in.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $locales = collect(config('hooli.locales'))->keys();
        $everyLanguage = fn (string $name) => ['urls' => $locales->mapWithKeys(fn (string $locale) => [$locale => localized_route($name, locale: $locale)])->all(), 'lastmod' => null];
        // A page and its translations, which share their latest date.
        $page = fn (Collection $translations) => [
            'urls' => $translations->mapWithKeys(fn (Guide|Topic $page) => [$page->locale => $page->url()])->all(),
            'lastmod' => $translations->max('updated')->toDateString(),
        ];

        $pages = [
            $everyLanguage('home'),
            $everyLanguage('guides'),
            $everyLanguage('privacy'),
            ...collect(config('hooli.guides'))
                ->map(fn (string $key) => Guide::get($key, 'en')->translations())
                ->filter(fn (Collection $translations) => $translations->isNotEmpty())
                ->map($page),
            // A hub changes with its pages: its date is that of its latest.
            ...collect(config('hooli.topics'))->keys()
                ->map(fn (string $kind) => Hub::get($kind, 'en')->translations())
                ->filter(fn (Collection $translations) => $translations->isNotEmpty())
                ->map(fn (Collection $hubs) => [
                    'urls' => $hubs->map->url()->all(),
                    'lastmod' => $hubs->flatMap->topics()->max('updated')->toDateString(),
                ]),
            ...$locales->flatMap(fn (string $locale) => Topic::all($locale))
                ->groupBy(fn (Topic $topic) => "$topic->kind/$topic->key")
                ->map($page),
        ];

        return response()->view('sitemap', ['pages' => $pages])->header('Content-Type', 'application/xml');
    }
}
