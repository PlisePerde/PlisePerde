{{-- The price of the size in the form and what goes with it: one block for the summary step and for the last step of a made-to-measure product. --}}
<div class="flex min-w-0 flex-col gap-title-desc transition-opacity in-data-price-stale:opacity-50" wire:loading.attr="aria-busy" data-wizard-price>
    {{-- Only the total is read out when it changes; the rest of the block is plain content. --}}
    <p class="sr-only" role="status" aria-live="polite" data-price-total>@if ($breakdown && $barPrice !== null){{ __('ds2_forms.wizard.total', ['price' => $barPrice]) }}@endif</p>
    <p class="type-caption" wire:loading.delay>{{ __('ds2_forms.wizard.updating') }}</p>
    @if ($breakdown)
        @if ($breakdown->isDealerPriced())
            <p class="type-caption" data-dealer-price>{{ __('store.cart.dealer_price') }}</p>
        @endif
        @if ($this->deliveryRange)
            <x-store.delivery-estimate :earliest="$this->deliveryRange['earliest']" :latest="$this->deliveryRange['latest']" :date-text="$this->delivery()" :live="false" />
        @endif
        @if ($this->chosenServices !== [])
            <ul class="type-body flex flex-col gap-list-item" data-chosen-services>
                @foreach ($this->chosenServices as $service)
                    <li class="flex flex-wrap justify-between gap-x-stack"><span class="min-w-0 break-words">{{ $service['name'] }}</span><span class="tabular-nums">{{ $this->formatMoney($money($service['totalMinor'], $service['enteredMinor'] ?? null)) }}</span></li>
                @endforeach
                <li class="flex flex-wrap justify-between gap-x-stack border-t border-border pt-title-desc-tight type-price"><span class="min-w-0 break-words">{{ __('store.wizard.total_with_services') }}</span><span class="tabular-nums">{{ $this->formatMoney($this->money($totals['withServices'])) }}</span></li>
            </ul>
        @endif
        @foreach ($this->priceNotices as $notice)
            <p class="type-caption" data-price-notice>{{ $notice }}</p>
        @endforeach
    @elseif ($this->priceThrottled)
        @if ($keptTotalMinor !== null)
            <div class="state-muted" data-kept-price><x-store.price :amount="$this->money($keptTotalMinor)" size="lg" /></div>
        @endif
        <p class="type-body" role="status" wire:poll.5s data-price-throttled>{{ __('store.wizard.price_updating') }}</p>
    @else
        @if ($pricing['errors'] !== [])
            @php($conflicts = collect($pricing['errors'])->reject(fn ($error): bool => in_array($error->code, [\App\Enums\ConfigurationErrorCode::OptionMissing, \App\Enums\ConfigurationErrorCode::SizeRequired], true))->map(fn ($error): string => (string) __('store.configuration.'.$error->code->value, $error->parameters))->unique()->values())
            @if ($conflicts->isNotEmpty())
                <x-store.alert variant="danger" data-price-errors>
                    @foreach ($conflicts as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </x-store.alert>
            @endif
        @endif
    @endif
</div>
