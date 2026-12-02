@inject('links', 'App\Features\ContentBlocks\Services\ContentLinkResolver')
<section class="bg-public-mist py-14 md:py-22">
    <x-public.container class="flex flex-col gap-7 md:gap-10">
        <x-public.section-heading :eyebrow="$data['eyebrow'] ?? null" :heading="$data['heading'] ?? null" :link="$data['link'] ?? null" link-below-on-mobile />
        {{-- Phones: one card per row, number beside the text. Wider: a grid of stacked cards. --}}
        <div class="grid gap-3 md:grid-cols-[repeat(auto-fit,minmax(15rem,1fr))] md:gap-4">
            @foreach ($data['items'] ?? [] as $item)
                @php($href = $links->resolve($item['url'] ?? null))
                <{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif @class([
                    'flex items-start gap-4 rounded-[1.125rem] border border-public-line bg-public-paper px-5 py-5.5 text-public-ink md:flex-col md:gap-3.5 md:px-6 md:py-6.5',
                    'transition hover:border-public-accent' => $href,
                ])>
                    <x-public.number-badge :number="$loop->iteration" class="shrink-0" />
                    <span class="flex min-w-0 flex-col gap-1.5 md:gap-3.5">
                        <span class="text-base leading-[1.4]">{{ $item['title'] ?? '' }}</span>
                        @if (filled($item['description'] ?? null))
                            <span class="text-[0.8125rem] leading-[1.75] text-public-muted">{{ $item['description'] }}</span>
                        @endif
                    </span>
                </{{ $href ? 'a' : 'div' }}>
            @endforeach
        </div>
        <x-public.more-link :link="$data['link'] ?? null" class="self-start md:hidden" />
    </x-public.container>
</section>
