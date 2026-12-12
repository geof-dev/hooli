{{--
    A product's score in its ring, as the app shows a result: the ring filled to the score in the colour of its $level,
    the score in Newsreader and "/100" under it. $class sizes it; the number scales with it. For the eye only: the text
    beside it says the same.
--}}
@php
    $ring = match ($level) {
        'fine' => 'stroke-fine-ring',
        'know' => 'stroke-know-ring',
        'swap' => 'stroke-swap-ring',
    };
@endphp
<span class="relative grid shrink-0 place-items-center [container-type:inline-size] {{ $class ?? 'size-16' }}" aria-hidden="true">
    <svg viewBox="0 0 40 40" class="absolute inset-0 size-full -rotate-90" focusable="false">
        <circle cx="20" cy="20" r="17.5" fill="none" stroke-width="3.2" class="stroke-ink/[.07]"/>
        <circle cx="20" cy="20" r="17.5" fill="none" stroke-width="3.2" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ $score }} 100" class="{{ $ring }}"/>
    </svg>
    <span class="grid justify-items-center">
        <span class="font-display text-[38cqi] leading-[.9]">{{ $score }}</span>
        <span class="text-[15cqi] leading-none text-ink-2">/100</span>
    </span>
</span>
