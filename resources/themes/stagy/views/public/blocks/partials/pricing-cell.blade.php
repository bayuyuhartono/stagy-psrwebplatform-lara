{{-- One comparison value: true = included (✓), false = not included (–), text otherwise. "Add-on" is muted. --}}
@if ($cell === true)
    <x-public.icon name="check" class="size-4.5 text-public-accent" stroke-width="2.8" /><span class="sr-only">{{ __('theme::site.pricing.included') }}</span>
@elseif ($cell === false || $cell === null)
    <span aria-hidden="true" class="my-2 inline-block h-0.5 w-3.5 bg-public-line"></span><span class="sr-only">{{ __('theme::site.pricing.not_included') }}</span>
@else
    <span @class(['text-[0.8125rem]', 'text-public-muted' => $cell === 'Add-on'])>{{ $cell }}</span>
@endif
