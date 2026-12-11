<?php

namespace App\Http\Controllers\Api;

use App\Article;
use App\Guide;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\Yaml\Yaml;

/**
 * What the app's Discover shows, in one answer the phone keeps for when it is offline: the articles, the guides, the
 * morning tips and the week's checks. It is the same for everyone: what suits the person, the phone works out itself.
 */
class DiscoverController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $asked = $request->query('locale');
        $locale = in_array($asked, config('hooli.app_locales'), true) ? $asked : 'en';

        return response()->json([
            'articles' => Article::all($locale)->map->toApp(),
            // In French where the site has them; it has no Estonian or Russian, whose readers get the English.
            'guides' => Guide::all(config("hooli.locales.$locale") ? $locale : 'en')->map(fn (Guide $guide) => [
                'id' => $guide->key,
                'title' => $guide->short,
                'minutes' => $guide->minutes,
                'url' => $guide->url(),
            ]),
            'tips' => array_column($this->words('tips'), $locale),
            'checks' => array_map(fn (array $check) => [
                'id' => $check['id'],
                'title' => $check['title'][$locale],
                'categories' => $check['categories'],
                'count' => $check['count'],
            ], $this->words('checks')),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function words(string $file): array
    {
        return Yaml::parseFile(resource_path("discover/$file.yaml"));
    }
}
