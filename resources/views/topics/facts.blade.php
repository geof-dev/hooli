{{--
    A topic's facts card: the app's notes on the ingredients or medicines of the page ($facts, from Topic::facts()), as
    the app shows them and with their sources, each under the page's name for it (never the app's names, which are for
    matching labels and hold words in other languages). A substance has its level, what it is, why it matters, and the
    hormones it was studied for, with how strong the evidence is. A medicine has its family, what to know, how to take
    it, and the questions to bring to the doctor, under it. When $together is set (a long card, which the page shows
    after its text), the questions two medicines or more share come once, after the last item, in the order first met.
    Nothing is red, as in the app.
--}}
@php
    $tones = ['doctor' => ['tag-know', __('Talk to your doctor')], 'info' => ['tag-fine', __('Good to know')]];
    $hormones = [
        'oestrogen' => __('Oestrogen'), 'testosterone' => __('Testosterone'), 'thyroid' => __('Thyroid hormones'),
        'progesterone' => __('Progesterone'), 'cortisol' => __('Cortisol'), 'insulin' => __('Insulin'),
    ];
    $evidence = ['lab' => __('in lab studies'), 'animal' => __('in animal studies'), 'human' => __('in studies of people')];
    // The questions two medicines or more share, for when those are shown together.
    $questions = collect($facts)->flatMap(fn (array $fact) => $fact['questions'] ?? []);
    $shared = $together ? $questions->intersect($questions->duplicates())->unique() : collect();
@endphp
<section class="rounded-[24px] bg-white p-6 shadow-[0_0_0_1px_var(--color-line)] sm:p-8" aria-labelledby="facts-title">
    <h2 id="facts-title" class="text-[clamp(28px,3vw,34px)]">{{ __('What Hooli says') }}</h2>
    <p class="mt-2 text-[16px] text-ink-2">{{ __('The notes the app shows in a scan, with their sources.') }}</p>

    <ul class="mt-6 grid gap-6">
        @foreach ($facts as $fact)
            @php
                $what = $fact['role'] ?? $fact['family'] ?? null;
                $text = $fact['why'] ?? $fact['summary'] ?? null;
                $own = collect($fact['questions'] ?? [])->diff($shared);
            @endphp
            <li class="grid gap-4 border-t border-line pt-6">
                <div class="grid gap-2">
                    <h3 class="text-[25px] leading-tight">{{ $fact['label'] }}</h3>
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        @if ($fact['type'] === 'substance')
                            @include('topics.level', ['level' => $fact['level']])
                        @else
                            <span class="tag {{ $tones[$fact['tone']][0] }}">{{ $tones[$fact['tone']][1] }}</span>
                        @endif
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

                @if ($own->isNotEmpty())
                    @include('topics.questions', ['questions' => $own, 'heading' => __('Questions for your next appointment')])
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

    {{-- With many medicines, the questions for the doctor are mostly the same: those come once, after the last one, under
         a heading that says whose they are. --}}
    @if ($shared->isNotEmpty())
        <div class="mt-6">@include('topics.questions', ['questions' => $shared, 'heading' => __('Questions for several of these medicines')])</div>
    @endif

    {{-- A medicine is never stopped on a page's word. --}}
    @if (collect($facts)->contains('type', 'medicine'))
        <p class="mt-6 rounded-[18px] bg-blush-pale p-4 text-[16px] font-semibold text-clay sm:px-5">{{ __('Don’t stop or change a medicine on your own: talk to your doctor.') }}</p>
    @endif
</section>
