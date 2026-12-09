{{-- The app, as the next step from a page: what it does for the reader, and where to get it. --}}
<aside class="on-pine grid content-start gap-3 rounded-[28px] bg-pine p-7 text-on-pine sm:p-8" aria-labelledby="app-card-title">
    <p id="app-card-title" class="font-display text-[30px] leading-[1.1]">{{ __('Check your own products') }}</p>
    <p class="max-w-[26em] text-[16px] text-on-pine-2">{{ __('Scan a label or a medicine box, and get the answer for your situation.') }}</p>
    <div class="mt-3">
        @include('partials.store-badges')
    </div>
</aside>
