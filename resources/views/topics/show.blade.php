@php
    $locale = app()->getLocale();
    $title = $topic->seoTitle;
    $description = $topic->description;
    $ogType = 'article';
    // A draft is only ever seen where drafts are shown: search engines are told to leave it out all the same.
    if (! $topic->live) {
        $robots = 'noindex';
    }
    $hubLink = [
        'name' => ['ingredients' => __('Ingredients'), 'medicines' => __('Medicines'), 'conditions' => __('Conditions')][$topic->kind],
        'url' => localized_route($topic->kind),
    ];
    $facts = $topic->facts();
    $related = $topic->related();

    $jsonLd = [
        ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $topic->title, 'description' => $description, 'inLanguage' => $locale,
            'url' => $topic->url(), 'mainEntityOfPage' => $topic->url(), 'image' => asset($locale === 'en' ? 'images/og.jpg' : "images/og-$locale.jpg"),
            'datePublished' => $topic->published->toDateString(), 'dateModified' => $topic->updated->toDateString(),
            'author' => ['@type' => 'Organization', 'name' => 'Hooli', 'url' => url('/')],
            'publisher' => ['@type' => 'Organization', 'name' => 'Hooli', 'url' => url('/'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/icon-512.png')]]],
        ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Hooli', 'item' => localized_route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $hubLink['name'], 'item' => $hubLink['url']],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $topic->short, 'item' => $topic->url()],
        ]],
    ];
    // Only a real check by a health professional is claimed. Schema.org says who reviewed a page on the page itself.
    if ($topic->reviewedBy) {
        $jsonLd[] = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'url' => $topic->url(),
            'reviewedBy' => ['@type' => 'Person', 'name' => $topic->reviewedBy['name'], 'jobTitle' => $topic->reviewedBy['title']],
            'lastReviewed' => $topic->updated->toDateString()];
    }
    if ($topic->faq) {
        $jsonLd[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn (array $item) => [
            '@type' => 'Question', 'name' => $item['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
        ], $topic->faq)];
    }
@endphp
@extends('layouts.site')

@section('content')
    @unless ($topic->live)
        <p class="gutter bg-blush-pale py-3 text-[16px] text-clay" role="status">
            <span class="wrap block"><span class="font-semibold">{{ __('Draft') }}.</span> {{ __('Not live yet: the public site hides this page until it has been checked.') }}</span>
        </p>
    @endunless

    {{-- The calm magazine look: a cream page, the title large, the answer close below it. --}}
    <div class="bg-cream">
        <section class="gutter pt-8 pb-12 sm:pt-12 sm:pb-16" aria-labelledby="topic-title">
            <div class="wrap grid gap-6">
                @include('guides.breadcrumbs', ['trail' => [$topic->short], 'hubLink' => $hubLink])
                <h1 id="topic-title" class="max-w-[17em] text-[clamp(38px,5.2vw,64px)] leading-[1.04]">{{ $topic->title }}</h1>
                <p class="max-w-[36em] text-[clamp(18px,1.7vw,21px)] text-ink-2">{{ $topic->description }}</p>
                <p class="flex flex-wrap gap-x-6 gap-y-1 text-[15px] text-ink-2">
                    <span>{{ __('Updated :date', ['date' => $topic->updated->locale($locale)->isoFormat('LL')]) }}</span>
                    <span>{{ __(':count min read', ['count' => $topic->minutes]) }}</span>
                    @if ($topic->reviewedBy)
                        <span>{{ __('Reviewed by :name, :title', ['name' => $topic->reviewedBy['name'], 'title' => $topic->reviewedBy['title']]) }}</span>
                    @endif
                </p>
            </div>
        </section>

        <div class="gutter pb-14 sm:pb-20">
            <div class="wrap grid gap-10 border-t-[1.5px] border-ink pt-10 sm:pt-14 lg:grid-cols-[14rem_minmax(0,41rem)] lg:justify-between lg:gap-16">
                {{-- The sections, to jump to: beside the text on wide screens, folded above it on phones. --}}
                <nav aria-labelledby="contents-title">
                    <details class="group rounded-[20px] bg-white shadow-[0_0_0_1px_var(--color-line)] lg:hidden">
                        <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4 font-semibold [&::-webkit-details-marker]:hidden">
                            {{ __('On this page') }}
                            <svg viewBox="0 0 16 16" class="size-4 text-sage-deep transition group-open:rotate-45" aria-hidden="true"><path d="M8 2v12M2 8h12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        </summary>
                        <ol class="grid gap-2 px-5 pb-5 text-[16px]">
                            @foreach ($topic->contents as $id => $heading)
                                <li><a class="text-ink-2 hover:text-ink hover:underline" href="#{{ $id }}">{{ $heading }}</a></li>
                            @endforeach
                        </ol>
                    </details>
                    <div class="sticky top-8 hidden gap-3 lg:grid">
                        <p id="contents-title" class="font-semibold">{{ __('On this page') }}</p>
                        <ol class="grid gap-2.5 border-l border-line text-[15px] leading-snug">
                            @foreach ($topic->contents as $id => $heading)
                                <li><a class="-ml-px block border-l border-transparent pl-4 text-ink-2 hover:border-sage-deep hover:text-ink" href="#{{ $id }}">{{ $heading }}</a></li>
                            @endforeach
                        </ol>
                    </div>
                </nav>

                <article class="grid gap-10">
                    {{-- The answer first, for the reader in a hurry. --}}
                    <div class="rounded-[24px] bg-mist p-6 sm:p-8">
                        <p class="font-display text-[26px] leading-tight">{{ __('In short') }}</p>
                        <ul class="mt-4 grid gap-3">
                            @foreach ($topic->points as $point)
                                <li class="flex gap-3"><span class="mt-[.6em] size-2 shrink-0 rounded-full bg-sage-deep"></span>{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>

                    @if ($facts)
                        @include('topics.facts', ['facts' => $facts])
                    @endif

                    <div class="prose">{!! $topic->html !!}</div>

                    @if ($topic->faq)
                        <section class="grid gap-6" aria-labelledby="faq-title">
                            <h2 id="faq-title" class="text-[clamp(30px,3.2vw,38px)]">{{ __('Questions and answers') }}</h2>
                            <div class="border-t border-line">
                                @foreach ($topic->faq as $item)
                                    <details class="group border-b border-line">
                                        <summary class="flex cursor-pointer list-none items-start justify-between gap-6 py-5 text-[20px] font-semibold [&::-webkit-details-marker]:hidden">
                                            {{ $item['q'] }}
                                            <svg viewBox="0 0 16 16" class="mt-1.5 size-4 shrink-0 text-sage-deep transition group-open:rotate-45" aria-hidden="true"><path d="M8 2v12M2 8h12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                        </summary>
                                        <p class="max-w-[38em] pb-6 text-ink-2">{{ $item['a'] }}</p>
                                    </details>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    <p class="rounded-[20px] bg-blush-pale p-5 text-[16px] text-clay">
                        <span class="font-semibold">{{ __('Hooli provides information, not medical advice.') }}</span>
                        {{ __('It does not replace diagnosis or treatment by a health professional. Always talk to your doctor before changing a medication.') }}
                    </p>
                </article>
            </div>
        </div>
    </div>

    {{-- Where to go next: the pages this one leads to, then the app. --}}
    <div class="gutter py-14 sm:py-20">
        <div class="wrap grid gap-8 lg:grid-cols-[14rem_minmax(0,41rem)] lg:justify-between lg:gap-16">
            @if ($related->isNotEmpty())
                <h2 id="related-title" class="text-[clamp(30px,3.4vw,40px)]">{{ __('Read next') }}</h2>
                <ul class="border-t border-line" aria-labelledby="related-title">
                    @foreach ($related as $other)
                        <li class="border-b border-line">
                            <a href="{{ $other->url() }}" class="group grid gap-2 py-6">
                                <span class="font-display text-[clamp(24px,2.4vw,30px)] leading-tight text-ink decoration-1 underline-offset-[.18em] group-hover:text-sage-deep group-hover:underline">{{ $other->title }}</span>
                                <span class="max-w-[38em] text-ink-2">{{ $other->description }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="lg:col-start-2">
                @include('partials.app-card')
            </div>
        </div>
    </div>
@endsection
