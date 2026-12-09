{{--
    The search box: it looks through every page of the language a reader can open (Topic::searchIndex) by any name
    it goes by, accents and capitals aside, and lists up to eight under it, as links. app.js runs it in the browser,
    with no request to the server. Without JavaScript the box stays hidden, and the lists of pages do the work.
    $id names its list of results, so that two boxes on one page never share one.
--}}
@php
    $kinds = collect(config('hooli.topics'))->keys()->mapWithKeys(fn (string $kind) => [$kind => \App\Hub::name($kind)]);
@endphp
<div class="grid gap-3" data-topic-search-box>
    <input type="search" class="topic-search" hidden data-topic-search
        aria-label="{{ __('Search an ingredient, a medicine or a condition') }}" placeholder="{{ __('Ingredient, medicine, condition') }}"
        aria-controls="{{ $id }}" autocomplete="off" spellcheck="false">
    <ul id="{{ $id }}" class="grid rounded-[16px] bg-white p-1.5 shadow-[0_0_0_1px_var(--color-line)]" data-topic-results data-kinds="{{ json_encode($kinds) }}" hidden></ul>
    <p class="sr-only" role="status" data-topic-status data-none="{{ __('No page on that yet.') }}" data-one="{{ __('One page found.') }}" data-many="{{ __(':count pages found.') }}"></p>
    <script type="application/json" data-topic-index>{!! json_encode(\App\Topic::searchIndex(app()->getLocale()), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
</div>
