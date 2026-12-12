{{--
    Every page's frame: what search engines and link previews read, the header and the footer. A page sets $title,
    $description and $jsonLd, then fills the content section. $alternates are the page's addresses in each language;
    a page whose route takes no parameters (home, guides) gets them from its route name. A page that is only in some
    languages (a topic live in French alone) lists those, and the first is the default when English isn't one of them.
    $robots, when set, tells search engines what to do with the page (noindex, for a draft shown locally).
    $headerSurface is the header's ground: the mist of the pages' title bands, or the home's paper.
--}}
@php
    $locale = app()->getLocale();
    $alternates ??= collect(config('hooli.locales'))
        ->map(fn (array $language, string $code) => localized_route(\Illuminate\Support\Str::after(request()->route()->getName(), '.'), locale: $code))
        ->all();
    $ogImage = asset($locale === 'en' ? 'images/og.jpg' : "images/og-$locale.jpg");
    $contact = config('hooli.contact');
    $stores = config('hooli.stores');
    $hubs = \App\Hub::all($locale);
    $headerSurface ??= 'bg-mist';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ $headerSurface === 'bg-shell' ? '#F4F0E9' : '#E3EADD' }}">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    @isset($robots)
        <meta name="robots" content="{{ $robots }}">
    @endisset
    <link rel="canonical" href="{{ $alternates[$locale] }}">
    @foreach ($alternates as $code => $url)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $alternates['en'] ?? \Illuminate\Support\Arr::first($alternates) }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="Hooli">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $alternates[$locale] }}">
    <meta property="og:locale" content="{{ config("hooli.locales.$locale.og") }}">
    @foreach (array_keys($alternates) as $code)
        @continue($code === $locale)
        <meta property="og:locale:alternate" content="{{ config("hooli.locales.$code.og") }}">
    @endforeach
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ __('Hooli. See which hormones your products touch.') }}">
    <meta name="twitter:card" content="summary_large_image">
    @foreach ($jsonLd ?? [] as $data)
        <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endforeach

    {{-- The icons' addresses carry their content's hash: browsers keep icons for days, and a new icon gets a new address. --}}
    @php($iconUrl = fn (string $file) => '/'.$file.'?v='.substr(md5_file(public_path($file)), 0, 8))
    <link rel="icon" href="{{ $iconUrl('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ $iconUrl('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ $iconUrl('apple-touch-icon.png') }}">
    <link rel="manifest" href="/site.webmanifest">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-sage-deep focus:px-4 focus:py-2 focus:font-semibold focus:text-cream">{{ __('Skip to content') }}</a>

{{-- For a visitor whose browser prefers another of the site's languages: app.js shows the one that matches. --}}
@foreach ($alternates as $code => $url)
    @continue($code === $locale)
    <div class="gutter bg-pine text-on-pine on-pine" data-lang-suggest="{{ $code }}" lang="{{ $code }}" hidden>
        <p class="wrap flex items-center justify-between gap-4 py-2.5 text-[15px]">
            <span>{{ __('This page is in English too.', locale: $code) }} <a class="link font-semibold" href="{{ $url }}" hreflang="{{ $code }}">{{ __('Read it in English', locale: $code) }}</a></span>
            <button type="button" class="grid size-8 shrink-0 place-items-center rounded-full hover:bg-white/10" data-lang-suggest-close aria-label="{{ __('Close', locale: $code) }}">
                <svg viewBox="0 0 16 16" class="size-3.5" aria-hidden="true"><path d="M3 3l10 10M13 3 3 13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
        </p>
    </div>
@endforeach

<header class="gutter {{ $headerSurface }}">
    <div class="wrap flex items-center justify-between gap-3 py-4 sm:py-5">
        <a href="{{ localized_route('home') }}" class="flex shrink-0 items-center gap-2.5 text-ink" aria-label="{{ __('Hooli, home') }}">
            @include('partials.icon-tile', ['class' => 'size-8 sm:size-9'])
            @include('partials.wordmark', ['class' => 'h-[22px] w-auto max-[359px]:hidden sm:h-[25px]'])
        </a>
        <nav class="flex items-center gap-1 lg:gap-2" aria-label="{{ __('Main') }}">
            {{-- The hubs and the guides on a wide screen; on a phone, the home page and the footer list them. --}}
            <ul class="hidden items-center text-[16px] font-semibold text-ink-2 sm:flex">
                @foreach ($hubs as $menuHub)
                    <li class="hidden lg:block"><a href="{{ $menuHub->url() }}" class="rounded-full px-3 py-2 hover:text-ink" @if (request()->routeIs("*.$menuHub->kind", "*.$menuHub->kind.show")) aria-current="page" @endif>{{ $menuHub->name }}</a></li>
                @endforeach
                <li><a href="{{ localized_route('guides') }}" class="rounded-full px-3 py-2 hover:text-ink" @if (request()->routeIs('*.guide*')) aria-current="page" @endif>{{ __('Guides') }}</a></li>
            </ul>
            @include('partials.language-menu')
            {{-- The badges in the footer, or on a phone its own store: app.js knows which phone it is. --}}
            <a href="#get-the-app" data-get-app data-ios="{{ $stores['ios'] }}" data-android="{{ $stores['android'] }}" class="ml-1 shrink-0 rounded-full bg-pine px-4 py-2.5 text-[15px] leading-tight font-semibold text-cream transition-colors hover:bg-sage-deep max-[359px]:ml-0 max-[359px]:px-3 max-[359px]:text-[14px] sm:px-5">{{ __('Get the app') }}</a>
        </nav>
    </div>
</header>

<main id="main">
    @yield('content')
</main>

<footer class="on-pine gutter bg-pine pt-16 pb-10 text-on-pine">
    <div class="wrap grid gap-12 md:grid-cols-2 lg:grid-cols-[1.25fr_1fr_1.2fr] lg:gap-14">
        <div class="grid content-start gap-4">
            <a href="{{ localized_route('home') }}" class="flex w-fit items-center gap-2.5 text-on-pine" aria-label="{{ __('Hooli, home') }}">
                @include('partials.icon-tile', ['class' => 'size-9'])
                @include('partials.wordmark', ['class' => 'h-[25px] w-auto', 'o' => '#F2C4B3'])
            </a>
            <p class="max-w-[24em] text-on-pine-2">{{ __('Care for your hormones, one scan at a time.') }}</p>
            {{-- Where every "Get the app" leads, with JavaScript or without. --}}
            <div id="get-the-app" class="mt-3 grid gap-3">
                <p class="font-semibold">{{ __('Get the app') }}</p>
                @include('partials.store-badges')
            </div>
            <div class="mt-3 grid gap-3">
                <p class="font-semibold">{{ __('Follow Hooli') }}</p>
                @include('partials.social-links')
            </div>
        </div>
        <nav class="grid content-start gap-7 sm:grid-cols-2 md:grid-cols-1" aria-label="{{ __('Footer') }}">
            @if ($hubs->isNotEmpty())
                <ul class="grid content-start gap-2 font-semibold">
                    @foreach ($hubs as $menuHub)
                        <li><a class="hover:underline" href="{{ $menuHub->url() }}">{{ $menuHub->name }}</a></li>
                    @endforeach
                </ul>
            @endif
            <div class="grid content-start gap-2">
                <p class="font-semibold"><a class="hover:underline" href="{{ localized_route('guides') }}">{{ __('Guides') }}</a></p>
                <ul class="grid gap-1.5 text-[16px] text-on-pine-2">
                    @foreach (\App\Guide::all($locale) as $guide)
                        <li><a class="hover:text-on-pine hover:underline" href="{{ $guide->url() }}">{{ $guide->short }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="grid content-start gap-2">
                <p class="font-semibold">{{ __('Language') }}</p>
                <ul class="flex flex-wrap gap-x-4 gap-y-1.5 text-[16px] text-on-pine-2">
                    @foreach ($alternates as $code => $url)
                        <li><a class="hover:text-on-pine hover:underline" href="{{ $url }}" hreflang="{{ $code }}" lang="{{ $code }}" @if ($code === $locale) aria-current="page" @endif>{{ config("hooli.locales.$code.name") }}</a></li>
                    @endforeach
                </ul>
            </div>
        </nav>
        <div class="grid content-start gap-5 md:col-span-2 lg:col-span-1">
            <p class="max-w-[38em] rounded-[20px] p-5 text-[16px] text-on-pine-2 shadow-[inset_0_0_0_1.5px_var(--color-line-pine)]">
                <span class="font-semibold text-on-pine">{{ __('Hooli provides information, not medical advice.') }}</span>
                {{ __('It does not replace diagnosis or treatment by a health professional. Always talk to your doctor before changing a medication.') }}
            </p>
            <ul class="grid gap-1.5 text-[16px] text-on-pine-2">
                <li><a class="link" href="mailto:{{ $contact }}">{{ $contact }}</a></li>
                <li><a class="link" href="{{ localized_route('privacy') }}">{{ __('Privacy policy') }}</a></li>
            </ul>
        </div>
    </div>
    <p class="wrap mt-12 border-t border-line-pine pt-6 text-[15px] text-on-pine-2">© {{ date('Y') }} Hooli. {{ __('No cookies, no trackers on this site.') }}</p>
    {{-- The attribution the store badges' guidelines ask for. --}}
    <p class="wrap mt-2 text-[13px] text-on-pine-2">{{ __('Google Play and the Google Play logo are trademarks of Google LLC. App Store is a service mark of Apple Inc.') }}</p>
</footer>
</body>
</html>
