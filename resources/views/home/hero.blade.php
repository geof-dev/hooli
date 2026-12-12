{{--
    The hero: the app's own pine card, page-wide, with what Hooli is on one side and the app on the other. The home
    screen stands in front (the image the page waits for, so it comes first), a perfume's result behind it, and that
    result's score beside them. The phones rise out of the card's bottom edge, which cuts them. The screens are the app in
    the page's language.
--}}
@php
    $screens = 'images/app/'.app()->getLocale();
@endphp
<div class="gutter pt-1 sm:pt-2">
    <section class="hero-pine on-pine wrap grid overflow-hidden rounded-[28px] text-on-pine sm:rounded-[36px] lg:grid-cols-[1.08fr_1fr]" aria-labelledby="hero-title">
        <div class="grid content-start justify-items-start gap-6 px-5 pt-8 sm:px-12 sm:pt-12 lg:pt-14 lg:pr-4 lg:pb-14 lg:pl-14">
            {{-- What Hooli reads, as the app's card shows its reader's situations. --}}
            <ul class="flex flex-wrap gap-1.5" aria-label="{{ __('What Hooli reads') }}">
                @foreach ([__('Food'), __('Cosmetics'), __('Household products'), __('Medicines')] as $kind)
                    <li class="rounded-full bg-on-pine/[.14] px-3 py-1.5 text-[14px] leading-tight font-semibold">{{ $kind }}</li>
                @endforeach
            </ul>
            <h1 id="hero-title" class="max-w-[11em] text-[clamp(44px,5.7vw,76px)] leading-[.98] tracking-[-.02em]">{{ __('See which hormones your products touch.') }}</h1>
            <p class="max-w-[29em] text-[clamp(17px,1.5vw,19px)] text-on-pine-2">{{ __('Point your phone at a food, a cosmetic or a medicine box. Hooli tells you, calmly, what may affect your hormones, and finds a better swap.') }}</p>
            <div class="mt-1">
                @include('partials.store-badges', ['class' => 'max-sm:gap-x-2.5 max-sm:[&_img]:h-11'])
            </div>
        </div>

        {{-- The stage. Under the words (below lg), it is the card's lower half. --}}
        <div class="relative mx-auto mt-10 h-[420px] w-full max-w-[380px] sm:h-[520px] sm:max-w-[520px] lg:mt-0 lg:h-[620px] lg:max-w-none">
            <div class="device absolute top-[150px] left-[178px] w-[160px] rotate-6 sm:top-[170px] sm:left-[262px] sm:w-[205px] lg:top-[190px] lg:left-[290px] lg:w-[230px]">
                <img src="{{ asset("$screens/perfume-397.webp") }}" srcset="{{ asset("$screens/perfume-397.webp") }} 397w, {{ asset("$screens/perfume-794.webp") }} 794w" sizes="(min-width: 1024px) 218px, (min-width: 640px) 193px, 148px" width="397" height="863" loading="lazy" alt="{{ __('Hooli’s result for a floral eau de parfum: 40, better to swap. Three of its 11 ingredients are worth a look.') }}">
            </div>
            <div class="device absolute top-[62px] left-[26px] w-[190px] sm:top-[64px] sm:left-[60px] sm:w-[240px] lg:top-[78px] lg:left-[70px] lg:w-[270px]">
                <img src="{{ asset("$screens/home-397.webp") }}" srcset="{{ asset("$screens/home-397.webp") }} 397w, {{ asset("$screens/home-794.webp") }} 794w" sizes="(min-width: 1024px) 258px, (min-width: 640px) 228px, 178px" width="397" height="863" fetchpriority="high" alt="{{ __('The home screen of the Hooli app: 6 of 11 products clear for you, 5 to check, and the six hormones they touch.') }}">
            </div>

            {{-- The perfume's score, as the app shows it: the image behind says it already. --}}
            <div class="absolute top-[14px] right-3 z-10 flex items-center gap-3 rounded-[20px] bg-card py-2.5 pr-4 pl-2.5 text-ink shadow-[0_24px_50px_-20px_rgb(0_0_0/.6)] sm:top-[40px] sm:right-auto sm:left-[250px] lg:top-[470px] lg:right-[3%] lg:left-auto" aria-hidden="true">
                @include('partials.ring', ['score' => 40, 'level' => 'swap', 'class' => 'size-14 sm:size-16'])
                <span class="grid justify-items-start gap-1">
                    <span class="font-display text-[18px] leading-tight sm:text-[20px]">{{ __('Floral eau de parfum') }}</span>
                    @include('topics.level', ['level' => 'swap'])
                </span>
            </div>
        </div>
    </section>
</div>
