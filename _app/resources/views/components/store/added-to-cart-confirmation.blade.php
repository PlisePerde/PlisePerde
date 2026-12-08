@props(['state' => 'success', 'name', 'variantSummary' => null, 'quantity' => 1, 'subtotal' => null, 'cartUrl' => null, 'checkoutUrl' => null, 'continueUrl' => null, 'continueAction' => null, 'retryAction' => null, 'retryUrl' => null, 'image' => null, 'announce' => true])

@php
    $failed = $state === 'error';
    $figures = app(\App\Services\Store\Shopping\ShoppingFigures::class);
    $retryAttributes = new \Illuminate\View\ComponentAttributeBag($retryAction === null ? ['data-added-retry' => ''] : ['wire:click' => $retryAction, 'data-added-retry' => '']);
    $continueAttributes = new \Illuminate\View\ComponentAttributeBag($continueAction === null ? [] : ['wire:click' => $continueAction]);
    $hasActions = $failed || array_any([$cartUrl, $checkoutUrl, $continueUrl, $continueAction], static fn (?string $way): bool => $way !== null);
@endphp

{{-- What happened after "Add to cart": the product, its variant, the quantity and the new subtotal with the three ways on (cart, checkout, keep shopping), or a failure with a retry. The wrapper is the live region, so the outcome is announced whether the panel is new or replaced in place; a host that already announces it passes `announce` false. --}}
<section {{ $attributes->class(['min-w-0 border bg-surface p-card', 'border-border-strong' => ! $failed, 'border-danger' => $failed]) }} aria-label="{{ __('shopping.added.region') }}" data-added-to-cart="{{ $state }}">
    <div @if ($announce) role="{{ $failed ? 'alert' : 'status' }}" @endif class="flex flex-col gap-3">
        <p @class(['flex items-start gap-2 font-medium', 'text-success' => ! $failed, 'text-danger' => $failed])>
            <x-store.icon :name="$failed ? 'exclamation-circle' : 'check-circle'" size="mt-0.5 size-5" />
            <span class="min-w-0">{{ $failed ? __('shopping.added.error') : __('shopping.added.success') }}</span>
        </p>
        <div class="flex min-w-0 gap-3">
            @if ($image !== null && ! $failed)
                <x-store.responsive-image :image="$image" :alt="$image->alt !== '' ? $image->alt : $name" sizes="80px" class="size-20 shrink-0 border border-border object-cover" />
            @endif
            <div class="type-body flex min-w-0 flex-1 flex-col gap-title-desc-tight">
                <p class="type-item-title min-w-0 break-words wrap-anywhere" data-added-name>{{ $name }}</p>
                @if ($failed)
                    <p class="text-text-body">{{ __('shopping.added.error_hint') }}</p>
                @else
                    @if ($variantSummary !== null)
                        <p class="text-text-muted" data-added-variant>{{ $variantSummary }}</p>
                    @endif
                    <p class="type-caption" data-added-quantity>{{ __('shopping.added.quantity', ['count' => $quantity]) }}</p>
                    @if ($subtotal !== null)
                        <p class="tabular-nums text-text-body" data-added-subtotal>{{ __('shopping.added.subtotal', ['amount' => $figures->money($subtotal)]) }}</p>
                    @endif
                @endif
            </div>
        </div>
    </div>
    @if ($hasActions)
        <div class="flex flex-wrap gap-action pt-stack">
            @if ($failed)
                @if ($retryUrl !== null)
                    <x-store.button :href="$retryUrl" data-added-retry>{{ __('shopping.added.retry') }}</x-store.button>
                @else
                    <x-store.button variant="primary" :attributes="$retryAttributes">{{ __('shopping.added.retry') }}</x-store.button>
                @endif
            @else
                @if ($cartUrl !== null)
                    <x-store.button variant="secondary" :href="$cartUrl">{{ __('shopping.added.view_cart') }}</x-store.button>
                @endif
                @if ($checkoutUrl !== null)
                    <x-store.button variant="primary" :href="$checkoutUrl">{{ __('shopping.added.checkout') }}</x-store.button>
                @endif
            @endif
            @if ($continueUrl !== null)
                <x-store.button variant="ghost" :href="$continueUrl">{{ __('shopping.added.continue') }}</x-store.button>
            @elseif ($continueAction !== null)
                <x-store.button variant="ghost" :attributes="$continueAttributes">{{ __('shopping.added.continue') }}</x-store.button>
            @endif
        </div>
    @endif
</section>
