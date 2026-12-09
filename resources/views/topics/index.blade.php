@php
    $locale = app()->getLocale();
    $title = $hub->seoTitle;
    $description = $hub->description;
    $topics = $hub->topics();

    $jsonLd = [
        ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $hub->title, 'url' => $hub->url(), 'inLanguage' => $locale, 'description' => $description,
            'hasPart' => $topics->map(fn ($topic) => ['@type' => 'Article', 'headline' => $topic->title, 'url' => $topic->url()])->all()],
        ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Hooli', 'item' => localized_route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $hub->name, 'item' => $hub->url()],
        ]],
    ];
@endphp
@extends('layouts.site')

@section('content')
    {{-- The calm magazine look: a cream page, the title large, a few words, the search, then a row per page. --}}
    <div class="bg-cream">
        <section class="gutter pt-8 pb-10 sm:pt-12 sm:pb-14" aria-labelledby="hub-title">
            <div class="wrap grid gap-6">
                @include('guides.breadcrumbs', ['trail' => [], 'hubLink' => ['name' => $hub->name, 'url' => $hub->url()]])
                <h1 id="hub-title" class="max-w-[16em] text-[clamp(38px,5.2vw,64px)] leading-[1.04]">{{ $hub->title }}</h1>
                <p class="max-w-[36em] text-[clamp(18px,1.7vw,21px)] text-ink-2">{{ $hub->description }}</p>
                <div class="prose max-w-[38em] text-[18px]">{!! \App\Links::withoutDrafts($hub->html) !!}</div>
                <div class="mt-2 max-w-[42rem]">
                    @include('topics.search', ['id' => 'hub-search-results'])
                </div>
            </div>
        </section>

        <div class="gutter pb-16 sm:pb-24">
            <ul class="wrap grid border-t-[1.5px] border-ink lg:grid-cols-2 lg:gap-x-16">
                @foreach ($topics as $topic)
                    @include('topics.card')
                @endforeach
            </ul>
        </div>
    </div>

    <div class="gutter py-14 sm:py-20">
        <div class="wrap">
            <div class="grid max-w-[41rem] gap-8">
                @include('partials.disclaimer')
                @include('partials.app-card')
            </div>
        </div>
    </div>
@endsection
