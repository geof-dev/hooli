{{-- A page ($topic) in its column of the home's hub: its short name and, for an ingredient, the app's level. --}}
<li class="border-b border-line">
    <a href="{{ $topic->url() }}" class="group flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-2.5 text-[17px] leading-snug">
        <span class="decoration-1 underline-offset-[.18em] group-hover:text-sage-deep group-hover:underline">{{ $topic->short }}</span>
        @if ($topic->level)
            <span class="text-[16px]">@include('topics.level', ['level' => $topic->level])</span>
        @endif
    </a>
</li>
