{{-- A phone on a mint panel, used for the e-ticket illustrations. Decorative, so hidden from assistive technology. --}}
<div {{ $attributes->class('flex min-w-0 flex-[0_1_25rem] justify-center') }} aria-hidden="true">
    <div class="flex w-full justify-center rounded-3xl bg-public-mint px-6 py-8 sm:rounded-[1.75rem] sm:px-12 sm:py-10">
        <div class="w-57.5 rounded-[2.125rem] sm:w-64 sm:rounded-[2.25rem] bg-public-ink p-2.5 shadow-[0_24px_48px_rgba(30,41,86,0.2)]">
            <div class="overflow-hidden rounded-[1.75rem] bg-public-paper">{{ $slot }}</div>
        </div>
    </div>
</div>
