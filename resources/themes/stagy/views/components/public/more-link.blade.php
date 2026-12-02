@props(['link' => null])

@inject('links', 'App\Features\ContentBlocks\Services\ContentLinkResolver')

{{-- A "see more →" link. Renders nothing without a label or a resolvable URL. --}}
@php($href = filled($link['label'] ?? null) ? $links->resolve($link['url'] ?? null) : null)
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class('inline-flex items-center gap-2 py-2.5 text-sm tracking-[0.04em] text-public-ink underline underline-offset-4 hover:text-public-accent') }}>{{ $link['label'] }} <x-public.icon name="arrow-right" class="size-4" /></a>
@endif
