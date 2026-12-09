{{--
    A topic's facts card: the app's notes on the ingredients or medicines of the page ($facts, from Topic::facts()), as
    the app shows them and with their sources, each under the page's name for it (never the app's names, which are for
    matching labels and hold words in other languages). A substance has its level, what it is, why it matters, and the
    hormones it was studied for, with how strong the evidence is. A medicine has its family, what to know, how to take
    it, and the questions to bring to the doctor. Nothing is red, as in the app.
--}}
@php
    $levels = [
        'fine' => ['tag-fine', __('No concern')],
        'know' => ['tag-know', __('Worth knowing')],
        'swap' => ['tag-swap', __('Better to swap')],
    ];
    $tones = ['doctor' => ['tag-know', __('Talk to your doctor')], 'info' => ['tag-fine', __('Good to know')]];
    $hormones = [
        'oestrogen' => __('Oestrogen'), 'testosterone' => __('Testosterone'), 'thyroid' => __('Thyroid hormones'),
        'progesterone' => __('Progesterone'), 'cortisol' => __('Cortisol'), 'insulin' => __('Insulin'),
    ];
    $evidence = ['lab' => __('in lab studies'), 'animal' => __('in animal studies'), 'human' => __('in studies of people')];
@endphp
<section class="rounded-[24px] bg-white p-6 shadow-[0_0_0_1px_var(--color-line)] sm:p-8" aria-labelledby="facts-title">
    <h2 id="facts-title" class="text-[clamp(28px,3vw,34px)]">{{ __('What Hooli says') }}</h2>
    <p class="mt-2 text-[16px] text-ink-2">{{ __('The notes the app shows in a scan, with their sources.') }}</p>

    <ul class="mt-6 grid gap-6">
        @foreach ($facts as $fact)
            @php
                [$tagClass, $tagWord] = $fact['type'] === 'substance' ? $levels[$fact['level']] : $tones[$fact['tone']];
                $what = $fact['role'] ?? $fact['family'] ?? null;
                $text = $fact['why'] ?? $fact['summary'] ?? null;
            @endphp
            <li class="grid gap-4 border-t border-line pt-6">
                <div class="grid gap-2">
                    <h3 class="text-[25px] leading-tight">{{ $fact['label'] }}</h3>
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        <span class="tag {{ $tagClass }}">{{ $tagWord }}</span>
                        @if ($what)
                            <span class="text-[15px] font-semibold text-sage-deep">{{ $what }}</span>
                        @endif
                    </p>
                </div>
                @if ($text)
                    <p class="leading-normal">{{ $text }}</p>
                @endif

                @if (! empty($fact['hormones']))
                    <div class="grid gap-1.5">
                        <p class="text-[15px] font-semibold">{{ __('Studied for') }}</p>
                        <ul class="grid gap-1 text-[16px] text-ink-2">
                            @foreach ($fact['hormones'] as $hormone => $how)
                                <li class="flex gap-2.5"><span class="mt-[.6em] size-1.5 shrink-0 rounded-full bg-sage"></span>{{ $hormones[$hormone] }}, {{ $evidence[$how] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($fact['tips']))
                    <div class="grid gap-1.5">
                        <p class="text-[15px] font-semibold">{{ __('To get the most from it') }}</p>
                        <ul class="grid gap-1 text-[16px]">
                            @foreach ($fact['tips'] as $tip)
                                <li class="flex gap-2.5"><span class="mt-[.6em] size-1.5 shrink-0 rounded-full bg-sage"></span>{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($fact['questions']))
                    <div class="rounded-[18px] bg-mist p-4 sm:p-5">
                        <p class="text-[15px] font-semibold text-sage-deep">{{ __('Questions for your next appointment') }}</p>
                        <ul class="mt-2 grid gap-1.5 text-[16px] leading-snug">
                            @foreach ($fact['questions'] as $question)
                                <li class="flex gap-2.5"><span class="mt-[.55em] size-1.5 shrink-0 rounded-full bg-sage"></span>{{ $question }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-0.5 text-[14px] leading-snug text-ink-2">
                    <p class="font-semibold">{{ __('Sources') }}</p>
                    <ul class="grid gap-0.5">
                        @foreach ($fact['sources'] as $source)
                            <li>{{ $source }}</li>
                        @endforeach
                    </ul>
                </div>
            </li>
        @endforeach
    </ul>

    {{-- A medicine is never stopped on a page's word. --}}
    @if (collect($facts)->contains('type', 'medicine'))
        <p class="mt-6 rounded-[18px] bg-blush-pale p-4 text-[16px] font-semibold text-clay sm:px-5">{{ __('Don’t stop or change a medicine on your own: talk to your doctor.') }}</p>
    @endif
</section>
