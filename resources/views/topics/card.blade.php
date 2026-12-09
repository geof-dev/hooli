{{-- A topic ($topic) as a row of its hub: its short name and, for an ingredient, the app's level; then its title. --}}
<li class="border-b border-line">
    <a href="{{ $topic->url() }}" class="group grid gap-1.5 py-5 sm:py-6">
        <span class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5">
            <span class="font-display text-[clamp(24px,2.4vw,30px)] leading-tight text-ink decoration-1 underline-offset-[.18em] group-hover:text-sage-deep group-hover:underline">{{ $topic->short }}</span>
            @if ($topic->level)
                @include('topics.level', ['level' => $topic->level])
            @endif
        </span>
        <span class="text-[16px] leading-snug text-ink-2">{{ $topic->title }}</span>
        @unless ($topic->live)
            <span class="text-[14px] font-semibold text-clay">{{ __('Draft') }}</span>
        @endunless
    </a>
</li>
