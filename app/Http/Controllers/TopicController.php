<?php

namespace App\Http\Controllers;

use App\Hub;
use App\Topic;
use Illuminate\View\View;

/** The topics, in the language of the URL: each kind's hub, and each page. A draft answers 404 unless drafts are shown. */
class TopicController extends Controller
{
    /** A hub lists the pages of its kind, and answers 404 until one of them is out. */
    public function index(string $kind): View
    {
        $hub = Hub::get($kind, app()->getLocale());
        abort_unless($hub->visible(), 404);

        return view('topics.index', [
            'hub' => $hub,
            'alternates' => $hub->translations()->map->url()->all(),
        ]);
    }

    // Laravel passes the slug from the URL first, then the kind its route sets as a default.
    public function show(string $slug, string $kind): View
    {
        $topic = Topic::find($kind, app()->getLocale(), $slug) ?? abort(404);

        return view('topics.show', [
            'topic' => $topic,
            'alternates' => $topic->translations()->map->url()->all(),
        ]);
    }
}
