{{-- The answer first, for the reader in a hurry: the page's key points ($points). $box and $dot colour the box and its bullets, against the page's. --}}
<div class="rounded-[24px] {{ $box }} p-6 sm:p-8">
    <p class="font-display text-[26px] leading-tight">{{ __('In short') }}</p>
    <ul class="mt-4 grid gap-3">
        @foreach ($points as $point)
            <li class="flex gap-3"><span class="mt-[.6em] size-2 shrink-0 rounded-full {{ $dot }}"></span>{{ $point }}</li>
        @endforeach
    </ul>
</div>
