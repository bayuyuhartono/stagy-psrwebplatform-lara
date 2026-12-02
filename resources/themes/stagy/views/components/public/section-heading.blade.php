@props(['eyebrow' => null, 'heading' => null, 'link' => null, 'level' => 2, 'linkBelowOnMobile' => false])

@inject('links', 'App\Features\ContentBlocks\Services\ContentLinkResolver')

{{--
    Eyebrow + heading on the left, an optional "see more" link on the right.
    With linkBelowOnMobile the link is hidden on phones; the block then renders
    <x-public.more-link class="md:hidden"> after its content instead.
--}}
@php($href = filled($link['label'] ?? null) ? $links->resolve($link['url'] ?? null) : null)
@if (filled($eyebrow) || filled($heading) || $href)
    <div {{ $attributes->class('flex flex-wrap items-end justify-between gap-x-10 gap-y-4') }}>
        <div class="flex max-w-160 flex-col gap-3">
            @if (filled($eyebrow))
                <x-public.eyebrow>{{ $eyebrow }}</x-public.eyebrow>
            @endif
            @if (filled($heading))
                <x-public.heading :level="$level" :text="$heading" />
            @endif
        </div>
        <x-public.more-link :link="$link" :class="$linkBelowOnMobile ? 'max-md:hidden' : ''" />
    </div>
@endif
