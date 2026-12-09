<?php

namespace App\Http\Controllers;

use App\Guide;
use Illuminate\Http\RedirectResponse;

/**
 * An Estonian guide's old address, which the app's Discover tab still opens: the same guide in English for good, or
 * the guides page when the slug isn't one of the three it knew.
 */
class RetiredGuideController extends Controller
{
    public function __invoke(string $slug): RedirectResponse
    {
        $key = config('hooli.retired.et_guides')[$slug] ?? null;

        return redirect($key ? Guide::get($key, 'en')->url() : localized_route('guides', locale: 'en'), 301);
    }
}
