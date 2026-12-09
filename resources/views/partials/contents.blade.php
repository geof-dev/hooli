{{--
    A page's sections, to jump to: beside the text on wide screens, folded above it on phones. $contents are the
    sections, by the id of their heading; $surface is the colour of the folded box, against the page's.
--}}
<nav aria-labelledby="contents-title">
    <details class="group rounded-[20px] {{ $surface }} shadow-[0_0_0_1px_var(--color-line)] lg:hidden">
        <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4 font-semibold [&::-webkit-details-marker]:hidden">
            {{ __('On this page') }}
            <svg viewBox="0 0 16 16" class="size-4 text-sage-deep transition group-open:rotate-45" aria-hidden="true"><path d="M8 2v12M2 8h12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </summary>
        <ol class="grid gap-2 px-5 pb-5 text-[16px]">
            @foreach ($contents as $id => $heading)
                <li><a class="text-ink-2 hover:text-ink hover:underline" href="#{{ $id }}">{{ $heading }}</a></li>
            @endforeach
        </ol>
    </details>
    <div class="sticky top-8 hidden gap-3 lg:grid">
        <p id="contents-title" class="font-semibold">{{ __('On this page') }}</p>
        <ol class="grid gap-2.5 border-l border-line text-[15px] leading-snug">
            @foreach ($contents as $id => $heading)
                <li><a class="-ml-px block border-l border-transparent pl-4 text-ink-2 hover:border-sage-deep hover:text-ink" href="#{{ $id }}">{{ $heading }}</a></li>
            @endforeach
        </ol>
    </div>
</nav>
