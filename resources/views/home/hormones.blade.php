{{--
    The six hormones the app reads products for, each as its tile, in the order of the app's home, with the app's own
    words for what each does ($hormones: the tile's two letters, the name, what it does).
--}}
<section class="gutter pb-16 sm:pb-24" aria-labelledby="hormones-title">
    <div class="wrap grid gap-10 lg:grid-cols-[1fr_1.55fr] lg:gap-16">
        <div class="grid content-start gap-4">
            <h2 id="hormones-title" class="max-w-[11em] text-[clamp(34px,4.2vw,48px)]">{{ __('Your hormones, one by one') }}</h2>
            <p class="max-w-[26em] text-ink-2">{{ __('What each one does, and which of your products are worth a look for it.') }}</p>
        </div>
        <ul class="grid gap-x-10 gap-y-7 sm:grid-cols-2">
            @foreach ($hormones as [$letters, $name, $what])
                <li class="flex items-start gap-4">
                    <span class="tile [--tile:56px] sm:[--tile:64px]" aria-hidden="true">{{ $letters[0] }}<span>{{ $letters[1] }}</span></span>
                    <div class="grid gap-1 pt-1">
                        <h3 class="text-[24px] leading-tight sm:text-[26px]">{{ $name }}</h3>
                        <p class="text-[16px] leading-snug text-ink-2">{{ $what }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
