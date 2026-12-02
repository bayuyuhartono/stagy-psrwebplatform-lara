@inject('catalog', 'App\Features\Pricing\Services\PricingCatalog')
@inject('prices', 'App\Features\Pricing\Services\PriceFormatter')

@php($addons = $catalog->for()['addons'])
@php($locale = app()->getLocale())

@if ($addons->isNotEmpty())
    <x-public.container as="section" class="flex flex-wrap items-start gap-x-14 gap-y-5 pt-12 pb-16 md:gap-y-8 md:pt-14 md:pb-22">
        <div class="flex min-w-0 flex-[1_1_18.75rem] flex-col gap-2.5 md:gap-3.5">
            @if (filled($data['eyebrow'] ?? null))
                <x-public.eyebrow>{{ $data['eyebrow'] }}</x-public.eyebrow>
            @endif
            @if (filled($data['heading'] ?? null))
                <x-public.heading :text="$data['heading']" />
            @endif
            @if (filled($data['intro'] ?? null))
                <p class="text-sm leading-[1.8] text-public-muted">{{ $data['intro'] }}</p>
            @endif
        </div>
        <div class="min-w-0 flex-[1.6_1_27.5rem] overflow-hidden rounded-[1.125rem] border border-public-line">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="bg-public-ink text-xs tracking-[0.06em] text-white">
                        <th scope="col" class="px-4.5 py-3.5 font-normal md:px-5.5">{{ __('theme::site.pricing.item') }}</th>
                        <th scope="col" class="px-4.5 py-3.5 text-right font-normal md:px-5.5">{{ __('theme::site.pricing.price') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($addons as $addon)
                        <tr @class(['border-t border-public-mint', 'bg-public-mist' => $loop->even])>
                            <th scope="row" class="px-4.5 py-3.5 leading-[1.5] font-normal md:px-5.5 md:py-4">{{ $addon->name }}</th>
                            {{-- Phones: unit on its own line under the price. --}}
                            <td class="px-4.5 py-3.5 text-right leading-[1.5] whitespace-nowrap md:px-5.5 md:py-4">{{ $prices->format($addon->price, $locale) }} @if (filled($addon->unit))<span class="block text-xs text-public-muted md:inline">{{ $addon->unit }}</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-public.container>
@endif
