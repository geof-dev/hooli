{{--
    Everything to look up: a search box and a column per hub ($hubs, the open ones) with each of its pages, then the
    two lead pages ($leads) once they are out, and the guides ($guides) until both are. A column shows its first six
    pages and folds the rest under "N more", so the columns stay even and every page stays a click from home. With no
    page out, there is nothing to look up: the guides alone, under their own heading.
--}}
@php
    $shown = 6;
@endphp
<section class="gutter bg-cream pt-16 sm:pt-24" aria-labelledby="look-title">
    <div class="wrap">
        @if ($hubs->isNotEmpty())
            <div class="grid gap-3 lg:flex lg:items-end lg:justify-between lg:gap-10">
                <h2 id="look-title" class="max-w-[13em] text-[clamp(34px,4.2vw,48px)]">{{ __('Look anything up, in plain words') }}</h2>
                <p class="max-w-[26em] text-[17px] text-ink-2">{{ __('What Hooli knows about ingredients, medicines and conditions, with the EU rules and the science behind it.') }}</p>
            </div>

            <div class="mt-7">
                @include('topics.search', ['id' => 'home-search-results'])
            </div>

            <div class="mt-6 grid border-t-[1.5px] border-ink md:grid-cols-3">
                @foreach ($hubs as $hub)
                    @php($topics = $hub->topics())
                    <div class="border-line pt-5 pb-6 not-first:border-t md:pr-6 md:not-first:border-t-0 md:not-first:border-l md:not-first:pl-6">
                        <a href="{{ $hub->url() }}" class="group flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                            <h3 class="text-[30px] decoration-1 underline-offset-[.18em] group-hover:underline">{{ $hub->name }}</h3>
                            <span class="shrink-0 text-[14px] font-semibold text-sage-deep">{{ __('See all (:count)', ['count' => $topics->count()]) }} <span aria-hidden="true">→</span></span>
                        </a>
                        <ul class="mt-2">
                            @foreach ($topics->take($shown) as $topic)
                                @include('home.topic-row')
                            @endforeach
                        </ul>
                        @if ($topics->count() > $shown)
                            <details class="group/more">
                                <summary class="flex cursor-pointer list-none items-center gap-2 border-b border-line py-3 text-[15px] font-semibold text-sage-deep group-not-open/more:border-transparent [&::-webkit-details-marker]:hidden">
                                    <svg viewBox="0 0 16 16" class="size-3.5 transition group-open/more:rotate-45" aria-hidden="true"><path d="M8 2v12M2 8h12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                    {{ __(':count more', ['count' => $topics->count() - $shown]) }}
                                </summary>
                                <ul>
                                    @foreach ($topics->skip($shown) as $topic)
                                        @include('home.topic-row')
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if ($leads)
            <div class="mt-8 grid gap-4 sm:gap-5 md:grid-cols-2">
                @foreach ($leads as $lead)
                    <a href="{{ $lead['url'] }}" @class(['group grid content-start gap-3 rounded-[24px] p-7 sm:p-8', 'bg-blush-pale' => $lead['kind'] === 'medicines', 'bg-mist' => $lead['kind'] !== 'medicines'])>
                        <span @class(['text-[13px] font-semibold tracking-[.14em] uppercase', 'text-clay' => $lead['kind'] === 'medicines', 'text-sage-deep' => $lead['kind'] !== 'medicines'])>{{ \App\Hub::name($lead['kind']) }}</span>
                        <h3 class="max-w-[17em] text-[clamp(28px,2.8vw,34px)] decoration-1 underline-offset-[.18em] group-hover:underline">{{ $lead['title'] }}</h3>
                        <span class="max-w-[34em] text-[16px] text-ink-2">{{ $lead['description'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if (count($leads) < 2)
            <div @class(['grid gap-8 lg:grid-cols-[1fr_1.35fr] lg:gap-20', 'mt-14' => $hubs->isNotEmpty()])>
                <div class="grid content-start justify-items-start gap-4">
                    @if ($hubs->isNotEmpty())
                        <h3 class="max-w-[12em] text-[clamp(28px,3vw,36px)]">{{ __('Guides for the bigger questions') }}</h3>
                    @else
                        <h2 id="look-title" class="max-w-[12em] text-[clamp(34px,4.2vw,48px)]">{{ __('Guides for the bigger questions') }}</h2>
                    @endif
                    <p class="max-w-[30em] text-ink-2">{{ __('Longer reads on what we’re asked most, in plain words, with every source listed.') }}</p>
                    <a class="link font-semibold" href="{{ localized_route('guides') }}">{{ __('All guides') }}</a>
                </div>
                @include('guides.list')
            </div>
        @endif
    </div>
</section>
