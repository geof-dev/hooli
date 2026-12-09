{{--
    Where a page sits: Hooli, its section, then $trail, the pages below it. The section is the guides, unless the page
    gives another as $hubLink, ['name' => …, 'url' => …]: a topic's hub.
--}}
@php
    $hubLink ??= ['name' => __('Guides'), 'url' => localized_route('guides')];
@endphp
<nav aria-label="{{ __('Breadcrumb') }}">
    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[15px] text-ink-2">
        <li><a class="hover:text-ink hover:underline" href="{{ localized_route('home') }}">Hooli</a></li>
        <li aria-hidden="true">/</li>
        @if ($trail)
            <li><a class="hover:text-ink hover:underline" href="{{ $hubLink['url'] }}">{{ $hubLink['name'] }}</a></li>
            @foreach ($trail as $item)
                <li aria-hidden="true">/</li>
                <li aria-current="page">{{ $item }}</li>
            @endforeach
        @else
            <li aria-current="page">{{ $hubLink['name'] }}</li>
        @endif
    </ol>
</nav>
