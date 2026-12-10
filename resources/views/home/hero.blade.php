{{--
    The hero: what Hooli is, in the app's own pine, and the app itself. The home screen stands in front (the image the
    page waits for, so it comes first), a sun cream's result behind it, and that result's score beside them. The header
    lies over the top of this section, so it starts lower.
--}}
<section class="hero-pine on-pine gutter overflow-hidden text-on-pine" aria-labelledby="hero-title">
    <div class="wrap grid gap-12 pt-28 sm:pt-32 lg:grid-cols-2 lg:items-end lg:gap-6 lg:pt-24">
        <div class="grid justify-items-start gap-6 lg:pb-24">
            <p class="text-[14px] font-semibold tracking-[.16em] text-on-pine-2 uppercase">{{ __('The hormone scanner') }}</p>
            <h1 id="hero-title" class="text-[clamp(46px,6.6vw,84px)] leading-[.98]">
                {{ __('Your home, scored for') }} <span class="text-blush italic">{{ __('your hormones.') }}</span>
            </h1>
            <p class="max-w-[27em] text-[clamp(18px,1.6vw,19px)] text-on-pine/85">{{ __('Point your phone at any label: shampoo, sun cream, chocolate, the pill. Hooli tells you in plain words what matters for your hormones, and which products to swap.') }}</p>
            <div class="mt-2">
                @include('partials.store-badges')
            </div>
        </div>

        {{-- The stage: the phones rise out of the section's bottom edge, which cuts them. Under the words (below lg), it
             moves up over its own empty top. --}}
        <div class="relative mx-auto h-[430px] w-full max-w-[360px] sm:-mt-24 sm:h-[600px] sm:max-w-[550px] lg:mx-0 lg:mt-0">
            <svg class="absolute -top-2 -right-6 size-[300px] sm:top-10 sm:right-2 sm:size-[430px]" viewBox="0 0 100 100" fill="none" stroke="#E3EADD" stroke-width="3.2" stroke-linejoin="round" stroke-linecap="round" opacity=".18" aria-hidden="true" focusable="false"><path d="M14 92V42L50 10l36 32v50z"/></svg>

            <div class="device absolute top-[175px] left-[200px] w-[160px] rotate-6 sm:top-[345px] sm:left-[330px] sm:w-[220px]">
                <img src="{{ asset('images/app/sun-397.webp') }}" srcset="{{ asset('images/app/sun-397.webp') }} 397w, {{ asset('images/app/sun-794.webp') }} 794w" sizes="(min-width: 640px) 206px, 146px" width="397" height="738" loading="lazy" alt="{{ __('Hooli’s result for a sun cream: 40, better to swap. Homosalate and octocrylene, two UV filters, are worth knowing.') }}">
            </div>
            <div class="device absolute top-[70px] left-[40px] w-[200px] sm:top-[181px] sm:left-[120px] sm:w-[260px]">
                <img src="{{ asset('images/app/home-397.webp') }}" srcset="{{ asset('images/app/home-397.webp') }} 397w, {{ asset('images/app/home-794.webp') }} 794w" sizes="(min-width: 640px) 246px, 186px" width="397" height="738" fetchpriority="high" alt="{{ __('The home screen of the Hooli app: 85 out of 100, your home is calm for your hormones.') }}">
            </div>

            {{-- The sun cream's score, as the app shows it: the image behind says it already. --}}
            <div class="absolute top-[22px] left-0 z-10 flex items-center gap-3 rounded-[20px] bg-cream py-3 pr-4 pl-4 text-ink shadow-[0_24px_50px_-20px_rgb(0_0_0/.6)] sm:top-[164px] sm:gap-3.5 sm:py-3.5 sm:pr-5" aria-hidden="true">
                <span class="font-display text-[38px] leading-none sm:text-[46px]">40</span>
                <span class="grid justify-items-start gap-1">
                    <span class="text-[14px] leading-tight font-semibold sm:text-[15px]">{{ __('Sun cream SPF 50') }}</span>
                    @include('topics.level', ['level' => 'swap'])
                </span>
            </div>
        </div>
    </div>
</section>
