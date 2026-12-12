{{--
    Four real results from the app ($scans: the screen, the product, its score or null, its level or null, a line on what
    it shows, the screen described, and how far down the screen its card looks), so a reader sees what Hooli does before
    reading about it. A medicine has no score and no level: the app checks medicines and never scores them, so its card
    says what it is, in the pink the app gives medicines.
--}}
<section class="gutter py-16 sm:py-24" aria-labelledby="scans-title">
    <div class="wrap">
        <h2 id="scans-title" class="max-w-[14em] text-[clamp(34px,4.2vw,48px)]">{{ __('Scan anything. Get a calm, clear answer.') }}</h2>
        <ul class="mt-8 grid grid-cols-2 gap-3 sm:mt-10 sm:gap-5 lg:grid-cols-4">
            @foreach ($scans as [$screen, $product, $score, $level, $note, $alt, $focus])
                <li class="grid content-start rounded-[20px] bg-card p-2 shadow-card sm:rounded-[24px] sm:p-2.5">
                    <div class="h-[170px] overflow-hidden rounded-[14px] bg-shell sm:h-[240px] sm:rounded-[18px]">
                        <img src="{{ asset("images/app/$locale/$screen-397.webp") }}" srcset="{{ asset("images/app/$locale/$screen-397.webp") }} 397w, {{ asset("images/app/$locale/$screen-794.webp") }} 794w" sizes="(min-width: 1024px) 270px, 45vw" width="397" height="863" loading="lazy" alt="{{ $alt }}" class="size-full object-cover" style="object-position: 50% {{ $focus }}%">
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-1.5 pt-3 sm:px-2 sm:pt-4">
                        @if ($score !== null)
                            @include('partials.ring', ['score' => $score, 'level' => $level, 'class' => 'size-12 sm:size-14'])
                            @include('topics.level')
                        @else
                            {{-- The app's mark for a medicine: a capsule on pink. --}}
                            <span class="grid size-12 shrink-0 place-items-center rounded-[14px] bg-blush-pale text-clay sm:size-14 sm:rounded-2xl" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" focusable="false"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7ZM8.5 8.5l7 7"/></svg>
                            </span>
                            <span class="tag bg-blush-pale text-clay">{{ __('Medicine check') }}</span>
                        @endif
                    </div>
                    <div class="grid gap-1.5 px-1.5 pt-3 pb-2 sm:px-2 sm:pb-2.5">
                        <h3 class="text-[19px] leading-[1.15] hyphens-auto sm:text-[22px]">{{ $product }}</h3>
                        <p class="text-[14px] leading-snug text-ink-2 sm:text-[15px]">{{ $note }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
