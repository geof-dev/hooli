<?php

use App\Http\Controllers\GuideController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\RetiredGuideController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TopicController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

// Every page, once per language: / and /guides in English, /fr and /fr/guides in French. Names carry the language
// (en.home, fr.home); localized_route() picks the current one.
foreach (config('hooli.locales') as $locale => $language) {
    Route::prefix($locale === 'en' ? '' : $locale)
        ->middleware(SetLocale::class.':'.$locale)
        ->name($locale.'.')
        ->group(function () use ($language) {
            Route::view('/', 'landing')->name('home');
            Route::get($language['guides'], [GuideController::class, 'index'])->name('guides');
            Route::get($language['guides'].'/{slug}', [GuideController::class, 'show'])->name('guide');
            // The app links to the English one, /privacy, from its profile and its paywall.
            Route::get($language['privacy'], PrivacyController::class)->name('privacy');
            // Each kind of topic has a hub (/ingredients, named ingredients) and its pages (/ingredients/parabens,
            // named ingredients.show), at the language's own word: /fr/medicaments for the medicines.
            foreach ($language['kinds'] as $kind => $path) {
                Route::get($path, [TopicController::class, 'index'])->defaults('kind', $kind)->name($kind);
                Route::get($path.'/{slug}', [TopicController::class, 'show'])->defaults('kind', $kind)->name("$kind.show");
            }
        });
}

// Estonian left the site, but the app still opens its addresses: the guides go to their English pages, for good, and
// the privacy policy stays in Estonian for the app's Estonian users, as a plain page outside the site's languages.
// The catch-all comes last, so it only takes what is left under /et.
Route::permanentRedirect('et', '/');
Route::permanentRedirect('et/juhendid', '/guides');
Route::get('et/juhendid/{slug}', RetiredGuideController::class);
Route::get('et/privaatsus', [PrivacyController::class, 'estonian'])->name('privacy.et');
Route::permanentRedirect('et/{any}', '/')->where('any', '.*');

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
