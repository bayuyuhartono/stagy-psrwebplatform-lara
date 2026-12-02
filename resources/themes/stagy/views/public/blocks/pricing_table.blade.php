@inject('catalog', 'App\Features\Pricing\Services\PricingCatalog')

@php($pricing = $catalog->for())
@php($plans = $pricing['plans'])
@php($locale = app()->getLocale())
@inject('themeSettings', 'App\Features\Themes\Services\ThemeSettings')
@php($demoUrl = localized_route('website.pages.show', $themeSettings->get('demo_page_slug', 'demo')))
{{-- Header button: "Pilih" when the plan's own button chooses it, "Konsultasi" when it asks to talk first. --}}
@php($headerAction = fn ($plan) => \Illuminate\Support\Str::startsWith((string) $plan->cta_label, __('theme::site.pricing.choose')) ? __('theme::site.pricing.choose') : __('theme::site.pricing.consult'))
{{-- Phones show one plan at a time; the highlighted plan is picked first. --}}
@php($selectedIndex = max(0, (int) $plans->search(fn ($plan) => $plan->is_highlighted)))

@if ($plans->count() > 1 && (filled($pricing['groups']) || filled($pricing['included_in_all'])))
    <x-public.container as="section" class="flex flex-col gap-5 pt-12 pb-2 md:gap-7 md:pt-18">
        <x-public.section-heading :eyebrow="$data['eyebrow'] ?? null" :heading="$data['heading'] ?? null" />

        @if (filled($pricing['groups']))
            {{-- Phones: plan picker + that plan's values. --}}
            <div data-pricing-tabs class="flex flex-col gap-3.5 md:hidden">
                <div role="tablist" aria-label="{{ __('theme::site.pricing.pick_plan') }}" class="grid grid-cols-2 gap-1 rounded-[0.875rem] bg-public-mint p-1">
                    @foreach ($plans as $index => $plan)
                        <button type="button" role="tab" id="pricing-tab-{{ $plan->id }}" aria-controls="pricing-panel-{{ $plan->id }}" aria-selected="{{ $index === $selectedIndex ? 'true' : 'false' }}" tabindex="{{ $index === $selectedIndex ? '0' : '-1' }}" data-pricing-tab class="min-h-11 truncate rounded-[0.625rem] px-1 text-xs tracking-[0.02em] text-public-muted transition aria-selected:bg-public-paper aria-selected:text-public-ink aria-selected:shadow-[0_2px_8px_rgba(30,41,86,0.1)]">{{ $plan->name }}</button>
                    @endforeach
                </div>

                @foreach ($plans as $index => $plan)
                    @php($isCustom = $plan->price === null)
                    <div role="tabpanel" id="pricing-panel-{{ $plan->id }}" aria-labelledby="pricing-tab-{{ $plan->id }}" data-pricing-panel @class(['flex flex-col gap-3.5', 'hidden' => $index !== $selectedIndex])>
                        <div @class(['flex flex-col gap-3.5 rounded-[1.125rem] p-5', 'bg-public-ink text-white' => $isCustom, 'bg-public-mist text-public-ink' => ! $isCustom])>
                            <span class="text-base">{{ $plan->name }}</span>
                            @if (filled($plan->cta_label))
                                <x-public.button :href="$plan->cta_url ?: $demoUrl" size="sm" :variant="$isCustom ? 'light' : 'primary'" class="w-full">{{ $plan->cta_label }}</x-public.button>
                            @endif
                        </div>

                        <div class="overflow-hidden rounded-[1.125rem] border border-public-line">
                            @foreach ($pricing['groups'] as $group)
                                <div class="bg-public-mint px-4.5 py-3 text-xs tracking-[0.04em]">{{ $group['title'] }}</div>
                                <dl>
                                    @foreach ($group['rows'] as $row)
                                        @php($cell = $row['cells'][$index] ?? null)
                                        <div class="flex items-center justify-between gap-4 border-t border-public-mint px-4.5 py-3.5 text-[0.8125rem] leading-[1.55]">
                                            <dt class="min-w-0">{{ $row['label'] }}</dt>
                                            <dd class="flex max-w-[46%] shrink-0 justify-end text-right">
                                                @include('public.blocks.partials.pricing-cell', ['cell' => $cell])
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Wider screens: every plan side by side. --}}
            <div class="relative hidden overflow-x-auto rounded-[1.375rem] border border-public-line bg-public-paper md:block" tabindex="0" role="region" aria-label="{{ $data['heading'] ?? __('theme::site.pricing.feature') }}">
                {{-- Fixed layout: every plan column gets the same width whatever its content. --}}
                <table class="w-full min-w-215 table-fixed border-collapse text-left text-sm">
                    <colgroup>
                        <col class="w-[26%]">
                        @foreach ($plans as $plan)
                            <col>
                        @endforeach
                    </colgroup>
                    <thead>
                        <tr class="border-b border-public-line">
                            <th scope="col" class="px-6 py-5.5 align-bottom text-xs font-normal tracking-[0.06em] text-public-muted">{{ __('theme::site.pricing.feature') }}</th>
                            @foreach ($plans as $plan)
                                <th scope="col" @class(['border-l border-public-mint px-4 py-5.5 align-top font-normal', 'bg-public-mist' => $plan->is_highlighted])>
                                    <span class="block text-[0.8125rem] whitespace-nowrap">{{ $plan->name }}</span>
                                    @if (filled($plan->cta_label))
                                        <x-public.button :href="$plan->cta_url ?: $demoUrl" size="sm" :variant="$plan->is_highlighted ? 'primary' : 'outline'" class="mt-3 w-full">{{ $headerAction($plan) }}<span class="sr-only"> {{ $plan->name }}</span></x-public.button>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    @foreach ($pricing['groups'] as $group)
                        <tbody>
                            <tr class="border-b border-public-line bg-public-mint">
                                <th scope="colgroup" colspan="{{ $plans->count() + 1 }}" class="px-6 py-4 text-[0.8125rem] font-normal tracking-[0.04em] text-public-ink">{{ $group['title'] }}</th>
                            </tr>
                            @foreach ($group['rows'] as $row)
                                <tr class="border-b border-public-mint">
                                    <th scope="row" class="px-6 py-4 align-middle font-normal leading-[1.6]">{{ $row['label'] }}</th>
                                    @foreach ($row['cells'] as $index => $cell)
                                        <td @class(['border-l border-public-mint px-4 py-4 align-middle leading-[1.5]', 'bg-public-mist' => $plans[$index]->is_highlighted])>
                                            @include('public.blocks.partials.pricing-cell', ['cell' => $cell])
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
            @if (filled($data['note'] ?? null))
                <p class="text-xs leading-[1.7] text-public-muted">{{ $data['note'] }}</p>
            @endif
        @endif

        @if (($data['show_included_in_all'] ?? true) && filled($pricing['included_in_all']))
            @php($planNames = $plans->pluck('name')->join(', ', $locale === 'id' ? ', dan ' : ', and '))
            <div class="mt-2 flex flex-col gap-4.5 rounded-[1.125rem] border border-public-line bg-public-mist px-5 py-6 md:mt-3 md:gap-5.5 md:rounded-[1.375rem] md:p-[clamp(1.375rem,3vw,2.25rem)]">
                <div class="flex flex-col gap-2">
                    <x-public.eyebrow>{{ __('theme::site.pricing.included_in_all_eyebrow') }}</x-public.eyebrow>
                    <h3 class="text-base leading-[1.45] font-normal md:text-lg">{{ __('theme::site.pricing.included_in_all_heading', ['count' => count($pricing['included_in_all']), 'plans' => $planNames]) }}</h3>
                </div>
                <ul class="grid gap-3 md:grid-cols-[repeat(auto-fill,minmax(15rem,1fr))] md:gap-x-7 md:gap-y-3.5">
                    @foreach ($pricing['included_in_all'] as $feature)
                        <li class="flex items-start gap-3 text-[0.8125rem] leading-[1.6]">
                            <span class="grid size-5.5 shrink-0 place-items-center rounded-[0.4375rem] bg-public-sage" aria-hidden="true">
                                <x-public.icon name="check" class="size-3 text-public-deep" stroke-width="3" />
                            </span>
                            <span>{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-public.container>
@endif
