@php
    $locale = app()->getLocale();
    $title = $topic->seoTitle;
    $description = $topic->description;
    $ogType = 'article';
    // A draft is only ever seen where drafts are shown: search engines are told to leave it out all the same.
    if (! $topic->live) {
        $robots = 'noindex';
    }
    $hub = \App\Hub::get($topic->kind, $locale);
    $hubLink = ['name' => $hub->name, 'url' => $hub->url()];
    $facts = $topic->facts();
    // A long card (more than two ingredients or medicines) would bury the text: it comes after it, with once the
    // questions its medicines share, and the list of the page's sections leads to it.
    $longFacts = count($facts) > 2;
    $contents = $topic->contents + ($longFacts ? ['facts-title' => __('What Hooli says')] : []);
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
    // Only a real check by a health professional is claimed, and its day only when the page gives it. Schema.org says
    // who reviewed a page on the page itself.
    if ($topic->reviewedBy) {
        $jsonLd[] = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'url' => $topic->url(),
            'reviewedBy' => ['@type' => 'Person', 'name' => $topic->reviewedBy['name'], 'jobTitle' => $topic->reviewedBy['title']]]
            + (isset($topic->reviewedBy['date']) ? ['lastReviewed' => \Illuminate\Support\Carbon::parse($topic->reviewedBy['date'])->toDateString()] : []);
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
                @include('partials.contents', ['contents' => $contents, 'surface' => 'bg-white'])

                <article class="grid gap-10">
                    @include('partials.in-short', ['points' => $topic->points, 'box' => 'bg-mist', 'dot' => 'bg-sage-deep'])

                    @if ($facts && ! $longFacts)
                        @include('topics.facts', ['facts' => $facts, 'together' => false])
                    @endif

                    <div class="prose">{!! \App\Links::withoutDrafts($topic->html) !!}</div>

                    @if ($facts && $longFacts)
                        @include('topics.facts', ['facts' => $facts, 'together' => true])
                    @endif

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

                    @include('partials.disclaimer')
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
