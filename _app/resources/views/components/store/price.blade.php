@props(['amount', 'compareAt' => null, 'size' => 'md', 'suffix' => null, 'startingFrom' => false, 'quietLabel' => false])

@php
    $formatter = app(\App\Services\Localization\MoneyFormatter::class);
    $locale = app()->getLocale();
    // "from :price" and ":price başlangıç fiyatı" put the words on different sides of the amount; the language decides.
    $free = $amount->isZero();
    [$before, $after] = $startingFrom && ! $free ? array_map(trim(...), explode(':price', (string) __('store.starting_from'), 2)) : ['', ''];
@endphp

{{-- quietLabel keeps the "from" words for screen readers and crawlers but does not draw them. The one price line, always in the same order: the current amount (with the words the language puts around "from"), the earlier amount, then the size the starting price belongs to. VAT words, unit price and conditions follow below it. --}}
<p {{ $attributes->class(['flex min-w-0 flex-wrap items-baseline gap-x-2', 'type-price-lg' => $size === 'lg', 'type-price' => $size !== 'lg']) }}>
    @if ($before !== '')
        <span @class(['type-body text-text-muted' => ! $quietLabel, 'sr-only' => $quietLabel])>{{ $before }}</span>
    @endif
    <span class="wrap-anywhere">{{ $free ? __('store.free_price') : $formatter->format($amount, $locale) }}</span>
    @if ($after !== '')
        <span @class(['type-body text-text-muted' => ! $quietLabel, 'sr-only' => $quietLabel])>{{ $after }}</span>
    @endif
    @if ($compareAt !== null)
        <span class="type-body text-text-muted">
            <span class="sr-only">{{ __('store.old_price') }}</span>
            <del>{{ $formatter->format($compareAt, $locale) }}</del>
        </span>
    @endif
    @if (! $startingFrom && filled($suffix))
        <span class="type-body text-text-muted">{{ $suffix }}</span>
    @endif
</p>
