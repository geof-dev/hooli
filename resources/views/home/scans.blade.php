{{--
    Four real results from the app ($scans: the screen, the product, its score, its level, a line on what it shows, the
    screen's description), so a reader sees what Hooli does before reading about it.
--}}
<section class="gutter py-16 sm:py-24" aria-labelledby="scans-title">
    <div class="wrap">
        <h2 id="scans-title" class="max-w-[14em] text-[clamp(34px,4.2vw,48px)]">{{ __('Scan anything. Get a calm, clear answer.') }}</h2>
        <ul class="mt-8 grid grid-cols-2 gap-3 sm:mt-10 sm:gap-5 lg:grid-cols-4">
            @foreach ($scans as [$screen, $product, $score, $level, $note, $alt])
                <li class="rounded-[20px] bg-cream p-2.5 shadow-[0_0_0_1px_var(--color-line)] sm:rounded-[24px] sm:p-4.5">
                    <div class="h-[150px] overflow-hidden rounded-[14px] bg-mist sm:h-[210px] sm:rounded-2xl">
                        <img src="{{ asset("images/app/$screen-397.webp") }}" srcset="{{ asset("images/app/$screen-397.webp") }} 397w, {{ asset("images/app/$screen-794.webp") }} 794w" sizes="(min-width: 1024px) 250px, 45vw" width="397" height="738" loading="lazy" alt="{{ $alt }}" class="w-full">
                    </div>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-x-2 gap-y-1.5 px-1 text-[15px] sm:mt-3.5 sm:px-0 sm:text-[16px]">
                        <span class="font-display text-[34px] leading-none sm:text-[40px]">{{ $score }}</span>
                        @if ($level === 'calm')
                            <span class="tag tag-fine">{{ __('Calm') }}</span>
                        @else
                            @include('topics.level')
                        @endif
                    </div>
                    <h3 class="mt-2 px-1 font-sans text-[15px] leading-snug font-semibold tracking-normal sm:px-0 sm:text-[16px]">{{ $product }}</h3>
                    <p class="px-1 pb-1 text-[14px] leading-snug text-ink-2 sm:px-0 sm:pb-0">{{ $note }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
