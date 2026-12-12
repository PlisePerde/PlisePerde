{{-- The size in the form, its quantity and its total: the last line of the size card (label at the start, size in the middle, total at the end). --}}
@if ($breakdown && $this->sizeSummary())
    @php($display = app(\App\Services\Pricing\PriceDisplay::class))
    <p class="type-caption grid grid-cols-[1fr_auto_1fr] items-baseline gap-x-action border border-border bg-surface-muted p-action tabular-nums" data-price-line>
        <span>{{ __('wizard.price_line_label') }}</span>
        <span class="text-center">{{ __('wizard.price_line_size', ['size' => $this->sizeSummary(), 'quantity' => $breakdown->quantity]) }}</span>
        <strong class="text-end font-bold text-text-strong">{{ trim($this->formatMoney($this->money($totalShown)).' '.$display->label($display->zone(), $this->product)) }}</strong>
    </p>
@endif
