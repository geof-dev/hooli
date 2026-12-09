@php
    $title = $guide->title.' | Hooli';
    $description = $guide->description;
    $ogType = 'article';
    $locale = app()->getLocale();

    $jsonLd = [
        ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $guide->title, 'description' => $description, 'inLanguage' => $locale,
            'url' => $guide->url(), 'mainEntityOfPage' => $guide->url(), 'image' => asset($locale === 'en' ? 'images/og.jpg' : "images/og-$locale.jpg"),
            'datePublished' => $guide->published->toDateString(), 'dateModified' => $guide->updated->toDateString(),
            'author' => ['@type' => 'Organization', 'name' => 'Hooli', 'url' => url('/')],
            'publisher' => ['@type' => 'Organization', 'name' => 'Hooli', 'url' => url('/'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/icon-512.png')]]],
        ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Hooli', 'item' => localized_route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('Guides'), 'item' => localized_route('guides')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $guide->short, 'item' => $guide->url()],
        ]],
    ];
@endphp
@extends('layouts.site')

@section('content')
    <section class="gutter bg-mist pt-8 pb-14 sm:pt-12 sm:pb-20" aria-labelledby="guide-title">
        <div class="wrap grid gap-6">
            @include('guides.breadcrumbs', ['trail' => [$guide->short]])
            <h1 id="guide-title" class="max-w-[17em] text-[clamp(38px,5.2vw,68px)] leading-[1.04]">{{ $guide->title }}</h1>
            <p class="max-w-[36em] text-[clamp(18px,1.7vw,21px)] text-ink-2">{{ $guide->description }}</p>
            <p class="flex flex-wrap gap-x-6 gap-y-1 text-[15px] text-ink-2">
                <span>{{ __('Updated :date', ['date' => $guide->updated->locale($locale)->isoFormat('LL')]) }}</span>
                <span>{{ __(':count min read', ['count' => $guide->minutes]) }}</span>
            </p>
        </div>
    </section>

    <div class="gutter py-14 sm:py-20">
        <div class="wrap grid gap-10 lg:grid-cols-[14rem_minmax(0,41rem)] lg:justify-between lg:gap-16">
            @include('partials.contents', ['contents' => $guide->contents, 'surface' => 'bg-cream'])

            <article class="grid gap-10">
                @include('partials.in-short', ['points' => $guide->points, 'box' => 'bg-cream shadow-[0_0_0_1px_var(--color-line)]', 'dot' => 'bg-sage'])

                <div class="prose">{!! \App\Links::withoutDrafts($guide->html) !!}</div>

                @include('partials.disclaimer')
            </article>
        </div>
    </div>

    <section class="gutter pb-20 sm:pb-28" aria-labelledby="more-title">
        <div class="wrap grid gap-8 lg:grid-cols-[14rem_minmax(0,41rem)] lg:justify-between lg:gap-16">
            <h2 id="more-title" class="text-[clamp(30px,3.4vw,40px)]">{{ __('More guides') }}</h2>
            @include('guides.list', ['guides' => \App\Guide::all($locale)->reject(fn ($other) => $other->key === $guide->key)])
        </div>
    </section>
@endsection
