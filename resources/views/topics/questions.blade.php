{{--
    The questions to bring to the doctor ($questions, a collection of strings), as the facts card shows them: in a box
    under a medicine, or once for the medicines that share them.
--}}
<div class="rounded-[18px] bg-mist p-4 sm:p-5">
    <p class="text-[15px] font-semibold text-sage-deep">{{ __('Questions for your next appointment') }}</p>
    <ul class="mt-2 grid gap-1.5 text-[16px] leading-snug">
        @foreach ($questions as $question)
            <li class="flex gap-2.5"><span class="mt-[.55em] size-1.5 shrink-0 rounded-full bg-sage"></span>{{ $question }}</li>
        @endforeach
    </ul>
</div>
