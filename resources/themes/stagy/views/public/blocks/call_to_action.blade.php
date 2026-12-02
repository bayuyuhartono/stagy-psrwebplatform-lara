<x-public.container as="section" class="pb-22">
    <div class="flex flex-wrap items-center justify-between gap-x-10 gap-y-6 rounded-3xl bg-public-ink px-6 py-9 text-white md:gap-y-7 md:rounded-[1.75rem] md:px-[clamp(1.5rem,5vw,4rem)] md:py-14">
        <div class="flex min-w-0 flex-[1_1_26.25rem] flex-col gap-3.5">
            <x-public.heading :text="$data['heading'] ?? ''" tone="text-public-sage" />
            @if (filled($data['body'] ?? null))
                <p class="text-sm leading-[1.8] text-public-on-ink">{{ $data['body'] }}</p>
            @endif
        </div>
        {{-- Phones: full-width buttons stacked. --}}
        <div class="flex w-full flex-col gap-2.5 sm:w-auto sm:flex-row sm:flex-wrap sm:gap-3">
            <x-public.button :href="$data['url'] ?? null" variant="light" class="w-full sm:w-auto">{{ $data['label'] ?? '' }}</x-public.button>
            @if (filled($data['secondary_action']['url'] ?? null))
                <x-public.button :href="$data['secondary_action']['url']" variant="accent" class="w-full sm:w-auto">{{ $data['secondary_action']['label'] ?? '' }}</x-public.button>
            @endif
        </div>
    </div>
</x-public.container>
