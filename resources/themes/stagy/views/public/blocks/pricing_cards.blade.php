@inject('catalog', 'App\Features\Pricing\Services\PricingCatalog')
@inject('prices', 'App\Features\Pricing\Services\PriceFormatter')

@php($plans = $catalog->for()['plans'])
@php($locale = app()->getLocale())
@inject('themeSettings', 'App\Features\Themes\Services\ThemeSettings')
@php($demoUrl = localized_route('website.pages.show', $themeSettings->get('demo_page_slug', 'demo')))

@if ($plans->isNotEmpty())
    @if (($data['variant'] ?? 'full') === 'summary')
        <x-public.container as="section" class="flex flex-col gap-7 py-14 md:gap-10 md:py-22">
            <x-public.section-heading :eyebrow="$data['eyebrow'] ?? null" :heading="$data['heading'] ?? null" :link="$data['link'] ?? null" link-below-on-mobile />
            <div class="flex flex-wrap items-stretch gap-4">
                @foreach ($plans as $plan)
                    @php($isCustom = $plan->price === null)
                    <div @class([
                        'relative flex min-w-0 flex-[1_1_14rem] flex-col gap-2.5 rounded-[1.125rem] px-6.5 py-7',
                        'bg-public-ink text-white' => $isCustom,
                        'border-2 border-public-accent' => ! $isCustom && $plan->is_highlighted,
                        'border border-public-line' => ! $isCustom && ! $plan->is_highlighted,
                    ])>
                        @if ($plan->is_highlighted && filled($plan->highlight_label))
                            <x-public.badge class="absolute -top-3.5 left-6">{{ $plan->highlight_label }}</x-public.badge>
                        @endif
                        <span class="text-base">{{ $plan->name }}</span>
                        @if ($plan->price !== null)
                            <span class="text-2xl leading-[1.2]">{{ $prices->format($plan->price, $locale) }}<span class="text-xs text-public-muted"> {{ __('theme::site.pricing.from') }}</span></span>
                        @else
                            <span class="text-2xl leading-[1.2]">{{ __('theme::site.pricing.custom') }}</span>
                        @endif
                        @if (filled($plan->tagline))
                            <span @class(['text-xs tracking-[0.03em]', 'text-public-on-ink' => $isCustom, 'text-public-muted' => ! $isCustom])>{{ $plan->tagline }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
            @if (filled($data['note'] ?? null))
                <p class="text-xs text-public-muted">{{ $data['note'] }}</p>
            @endif
            <x-public.more-link :link="$data['link'] ?? null" class="self-start md:hidden" />
        </x-public.container>
    @else
        <x-public.container as="section" class="flex flex-col gap-8 pt-4 pb-16">
            @if (filled($data['heading'] ?? null) || filled($data['eyebrow'] ?? null))
                <x-public.section-heading :eyebrow="$data['eyebrow'] ?? null" :heading="$data['heading'] ?? null" :link="$data['link'] ?? null" />
            @endif
            @if (filled($data['intro'] ?? null))
                <p class="max-w-155 leading-[1.8] text-public-muted">{{ $data['intro'] }}</p>
            @endif
            <div class="flex flex-wrap items-stretch gap-6 md:gap-5">
                @foreach ($plans as $plan)
                    @php($isCustom = $plan->price === null)
                    <article @class([
                        'relative flex min-w-0 flex-[1_1_15rem] flex-col gap-5 rounded-[1.25rem] px-6 py-7 md:gap-5.5 md:px-7 md:py-8',
                        'bg-public-ink text-white' => $isCustom,
                        'bg-public-paper' => ! $isCustom,
                        'border-2 border-public-accent shadow-[0_18px_40px_rgba(30,41,86,0.1)]' => ! $isCustom && $plan->is_highlighted,
                        'border border-public-line' => ! $isCustom && ! $plan->is_highlighted,
                    ])>
                        @if ($plan->is_highlighted && filled($plan->highlight_label))
                            <x-public.badge class="absolute -top-3.5 left-7">{{ $plan->highlight_label }}</x-public.badge>
                        @endif
                        <div class="flex flex-col gap-1.5">
                            <h2 class="text-lg font-normal">{{ $plan->name }}</h2>
                            @if (filled($plan->tagline))
                                <span @class(['text-xs tracking-[0.03em]', 'text-public-on-ink' => $isCustom, 'text-public-muted' => ! $isCustom])>{{ $plan->tagline }}</span>
                            @endif
                        </div>
                        <div class="flex flex-col gap-1.5">
                            @if ($plan->price !== null)
                                <span class="text-[1.625rem] leading-[1.15] whitespace-nowrap">{{ $prices->format($plan->price, $locale) }}</span>
                                <span class="text-xs leading-[1.6] text-public-muted">
                                    {{ __('theme::site.pricing.starting_from') }} · {{ __('theme::site.pricing.per_event') }}@if ($plan->extra_guest_price !== null) · {{ __('theme::site.pricing.extra_guest', ['price' => $prices->format($plan->extra_guest_price, $locale)]) }}@endif
                                </span>
                            @else
                                <span class="text-[1.625rem] leading-[1.15]">{{ __('theme::site.pricing.custom') }}</span>
                                <span class="text-xs leading-[1.6] text-public-on-ink">{{ __('theme::site.pricing.custom_note') }}</span>
                            @endif
                        </div>
                        {{-- A line ending in ":" ("Semua fitur Basic, plus:") introduces the rest, so it is set in green. --}}
                        <ul class="flex flex-1 flex-col gap-3 text-sm leading-[1.6]">
                            @foreach ($plan->features as $feature)
                                <li @class(['text-public-sage' => $isCustom && str_ends_with($feature, ':'), 'text-public-accent' => ! $isCustom && str_ends_with($feature, ':')])>{{ $feature }}</li>
                            @endforeach
                        </ul>
                        @if (filled($plan->cta_label))
                            <x-public.button :href="$plan->cta_url ?: $demoUrl" :variant="$isCustom ? 'light' : ($plan->is_highlighted ? 'primary' : 'outline')" class="w-full">{{ $plan->cta_label }}</x-public.button>
                        @endif
                    </article>
                @endforeach
            </div>
            @if (filled($data['note'] ?? null))
                <p class="text-center text-xs leading-[1.7] text-public-muted">{{ $data['note'] }}</p>
            @endif
        </x-public.container>
    @endif
@endif
