<?php

namespace App\Http\Controllers;

use App\Guide;
use Illuminate\Http\RedirectResponse;

/**
 * An Estonian guide's old address, which the app's Discover tab still opens: the same guide in English for good (or
 * straight to the topic that replaced it), or the guides page when the slug isn't one of the three it knew.
 */
class RetiredGuideController extends Controller
{
    public function __invoke(string $slug): RedirectResponse
    {
        $key = config('hooli.retired.et_guides')[$slug] ?? null;
        $guide = $key ? Guide::get($key, 'en') : null;

        return redirect($guide ? $guide->replacement() ?? $guide->url() : localized_route('guides', locale: 'en'), 301);
    }
}
