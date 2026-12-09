{{--
    The privacy policy in Estonian, for the app's Estonian users. Estonian is not a language of the site, so this is not
    the site's layout: no header menu, no language menu, no hreflang, and it is not in the sitemap. Its words come from
    resources/privacy/et.md, which is why nothing here goes through __().
--}}
<!DOCTYPE html>
<html lang="et">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#E3EADD">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ route('privacy.et') }}">

    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen">
<header class="gutter bg-mist">
    <div class="wrap flex items-center gap-2.5 py-4 sm:py-5">
        @include('partials.icon-tile', ['class' => 'size-7 sm:size-8'])
        <span class="font-display text-[28px] leading-none text-ink sm:text-[32px]">Hooli</span>
    </div>
</header>

<main>
    <section class="gutter bg-mist pt-8 pb-14 sm:pt-12 sm:pb-20" aria-labelledby="privacy-title">
        <div class="wrap grid gap-6">
            <h1 id="privacy-title" class="max-w-[17em] text-[clamp(38px,5.2vw,68px)] leading-[1.04]">{{ $heading }}</h1>
            <p class="max-w-[36em] text-[clamp(18px,1.7vw,21px)] text-ink-2">{{ $description }}</p>
            <p class="text-[15px] text-ink-2">{{ $updatedLabel }} {{ $updated }}</p>
        </div>
    </section>

    <div class="gutter py-14 sm:py-20">
        <div class="wrap">
            <article class="prose max-w-[41rem]">{!! $html !!}</article>
        </div>
    </div>
</main>

<footer class="on-pine gutter bg-pine py-10 text-on-pine">
    <p class="wrap"><a class="link" href="mailto:{{ config('hooli.contact') }}">{{ config('hooli.contact') }}</a></p>
</footer>
</body>
</html>
