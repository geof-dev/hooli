{{-- The app's level for an ingredient ($level: fine, know or swap), as the app shows it. Never red. --}}
@php
    [$class, $word] = match ($level) {
        'fine' => ['tag-fine', __('No concern')],
        'know' => ['tag-know', __('Worth knowing')],
        'swap' => ['tag-swap', __('Better to swap')],
    };
@endphp
<span class="tag {{ $class }}">{{ $word }}</span>
