@php
    $locale = app()->getLocale();
    $title = __('Hooli: the hormone scanner for products and medicines');
    $description = __('Hooli scans the labels of your food, cosmetics, household products and medicines, shows which hormones they may affect, and where its notes come from.');
    $contact = config('hooli.contact');
    $stores = config('hooli.stores');
    // The header lies on the page's paper, above the hero's card.
    $headerSurface = 'bg-shell';

    // [the screen, the product, its score, its level, what the result shows, the screen described, how far down the
    // screen the card looks, in %]. The screens are the app's own, in the page's language (scripts/app-screens.py): the
    // swaps are the cereal's, and the French app shows other products there, hence their name in lang/fr.json. A
    // medicine has neither score nor level: the app checks medicines and never scores them.
    $scans = [
        ['perfume', __('Floral eau de parfum'), 40, 'swap', __('3 ingredients worth a look'), __('Hooli’s result for a floral eau de parfum: 40, better to swap. Three of its 11 ingredients are worth a look.'), 72],
        ['cereal', __('Honey breakfast cereal'), 68, 'know', __('Advice that adapts to PCOS'), __('Hooli’s result for a honey breakfast cereal: 68, worth knowing, with advice on sugar for someone with PCOS.'), 88],
        ['swaps', __('Bite size wheat shreds'), 100, 'fine', __('A better swap, ranked by its score alone'), __('Hooli’s better swaps for the cereal: two products at 100, sold near you.'), 86],
        ['medicine', __('Levothyroxine'), null, null, __('How to take it, and questions for your doctor'), __('Hooli’s check of levothyroxine: how to take it, and questions for your next appointment.'), 72],
    ];

    // The six hormones of the app's home, in its order, with its words: the tile's letters, the name, what it does.
    $hormones = [
        ['In', __('Insulin'), __('Moves sugar from your blood into your cells.')],
        ['Te', __('Testosterone'), __('Energy, libido and muscle.')],
        ['Th', __('Thyroid hormones'), __('Your energy and metabolism.')],
        ['Oe', __('Oestrogen'), __('Guides your cycle, bones and skin.')],
        ['Pr', __('Progesterone'), __('Steadies the second half of your cycle, and supports pregnancy.')],
        ['Co', __('Cortisol'), __('Your stress hormone.')],
    ];

    // The hub: the open hubs, then the two pages that lead the way once each is out: the meningioma pill list and the
    // list of ingredients. Until both are, the guides show.
    $hubs = \App\Hub::all($locale);
    $guides = \App\Guide::all($locale);
    $pillList = \App\Topic::all($locale, 'medicines')->firstWhere('key', 'meningioma-pill-list');
    $ingredients = $hubs->firstWhere('kind', 'ingredients');
    $leads = array_values(array_filter([
        $pillList ? ['kind' => 'medicines', 'title' => $pillList->title, 'description' => $pillList->description, 'url' => $pillList->url()] : null,
        $ingredients ? ['kind' => 'ingredients', 'title' => $ingredients->title, 'description' => $ingredients->description, 'url' => $ingredients->url()] : null,
    ]));

    // Only what is true of the app: the sources of its own notes (those its AI writes have none), and the privacy
    // policy's own words.
    $promises = [
        [__('Sourced'), __('Hooli’s own notes show their sources: EU law, SCCS, EFSA, EMA, WHO.')],
        [__('On your phone'), __('Your health profile and your scans stay on your phone.')],
        [__('No ads'), __('The app shows no advertising, and this site sets no cookies.')],
    ];

    $faq = [
        ['q' => __('Is Hooli medical advice?'), 'a' => __('No. Hooli gives you information, so you can make everyday choices and bring better questions to your doctor. It doesn’t diagnose anything, and it doesn’t replace diagnosis or treatment by a health professional. Always talk to your doctor before changing a medication.')],
        ['q' => __('What are endocrine disruptors?'), 'a' => __('Substances that can interfere with how hormones work. Some are found in everyday products: certain preservatives and UV filters in cosmetics, bisphenols in some plastics, PFAS in non-stick and waterproof coatings. EU rules ban or limit many of them, and you can lower your exposure further with a few simple habits.'), 'guide' => $guides->firstWhere('key', 'endocrine-disruptors')],
        ['q' => __('Is my data private?'), 'a' => __('Yes. Your health profile is used for one thing: adapting Hooli’s advice to you. It is never sold or used for advertising, and you can delete it whenever you like. Hooli follows the GDPR, the European data protection law that gives health data its strongest protection. This website sets no cookies and uses no trackers.')],
        ['q' => __('Where does Hooli’s information come from?'), 'a' => __('From health agencies and scientific assessments, such as those of the European Commission’s Scientific Committee on Consumer Safety, the European Food Safety Authority and the European Medicines Agency. Hooli’s notes name their sources, so you can check them or take them to your doctor.')],
        ['q' => __('Where can I use Hooli, and in which languages?'), 'a' => __('Hooli starts in Europe. The app speaks English, French and Russian, and this site English and French. Safer swaps show products sold in your country.')],
    ];

    $jsonLd = [
        ['@context' => 'https://schema.org', '@type' => 'Organization', '@id' => url('/').'#organization', 'name' => 'Hooli', 'url' => url('/'), 'logo' => asset('images/icon-512.png'), 'email' => $contact,
            'sameAs' => array_values(array_filter(config('hooli.socials')))],
        ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Hooli', 'url' => url('/'), 'inLanguage' => $locale, 'description' => $description, 'publisher' => ['@id' => url('/').'#organization']],
        // The app, free to download, on both stores. No rating: the site shows none.
        ['@context' => 'https://schema.org', '@type' => 'MobileApplication', 'name' => 'Hooli', 'description' => $description,
            'operatingSystem' => 'iOS, Android', 'applicationCategory' => 'HealthApplication',
            'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'EUR'],
            'installUrl' => [$stores['ios'], $stores['android']], 'publisher' => ['@id' => url('/').'#organization']],
        ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn (array $item) => [
            '@type' => 'Question', 'name' => $item['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
        ], $faq)],
    ];
@endphp
@extends('layouts.site')

@section('content')
    @include('home.hero')
    @include('home.scans')
    @include('home.hormones')
    @include('home.hub')

    {{-- Why Hooli exists, and the promises it keeps: the calm part. --}}
    <div class="gutter bg-cream pt-16 pb-16 sm:pt-24 sm:pb-24">
        <div class="wrap grid gap-5">
            <section class="grid gap-5 rounded-[28px] bg-blush-pale p-7 sm:p-10 lg:grid-cols-[1fr_1.4fr] lg:items-center lg:gap-10 lg:px-11" aria-labelledby="story-title">
                <h2 id="story-title" class="text-[clamp(32px,3.4vw,40px)]">{{ __('Why I built Hooli') }}</h2>
                <div class="grid gap-4">
                    <p class="text-[18px] leading-[1.65]">{{ __('My wife had surgery for a meningioma that had come back: a tumour that can be influenced by hormones.') }} {{ __('We wanted to know what to change at home, and the answers were scattered and frightening. Hooli is the calm tool we were missing.') }}</p>
                    <p class="flex items-center gap-3 text-[15px] leading-snug text-clay">
                        @include('partials.icon-tile', ['class' => 'size-8 shrink-0'])
                        <span>{{ __('Hooli means “care!” in Estonian, as in hooli endast: take care of yourself.') }}</span>
                    </p>
                </div>
            </section>

            <ul class="on-pine grid rounded-[28px] bg-pine text-on-pine md:grid-cols-3">
                @foreach ($promises as [$word, $text])
                    <li class="grid content-start gap-2 border-line-pine px-7 py-7 not-last:border-b sm:px-8 sm:py-8 md:not-last:border-r md:not-last:border-b-0">
                        <p class="font-display text-[clamp(36px,3.6vw,46px)] leading-none text-blush">{{ $word }}</p>
                        <p class="text-[16px] text-on-pine-2">{{ $text }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Questions people ask before downloading. The same answers feed the FAQ structured data. --}}
    <section id="faq" class="gutter py-16 sm:py-24" aria-labelledby="faq-title">
        <div class="wrap grid gap-10 lg:grid-cols-[1fr_1.35fr] lg:gap-20">
            <h2 id="faq-title" class="text-[clamp(34px,4.2vw,48px)]">{{ __('Questions and answers') }}</h2>
            <div class="border-t border-line">
                @foreach ($faq as $item)
                    <details class="group border-b border-line">
                        <summary class="flex cursor-pointer list-none items-start justify-between gap-6 py-5 text-[20px] font-semibold [&::-webkit-details-marker]:hidden">
                            {{ $item['q'] }}
                            <svg viewBox="0 0 16 16" class="mt-1.5 size-4 shrink-0 text-sage-deep transition group-open:rotate-45" aria-hidden="true"><path d="M8 2v12M2 8h12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        </summary>
                        <div class="grid max-w-[38em] gap-3 pb-6 text-ink-2">
                            <p>{{ $item['a'] }}</p>
                            @isset($item['guide'])
                                <p class="text-[16px]"><a class="link font-semibold" href="{{ $item['guide']->url() }}">{{ __('Read the guide: :title', ['title' => $item['guide']->short]) }}</a></p>
                            @endisset
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endsection
