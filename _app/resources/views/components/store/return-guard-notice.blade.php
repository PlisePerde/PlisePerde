@props(['returnUrl' => null, 'guard' => false, 'returnLabel' => null])

{{-- The warning shown on the payment screen: do not use back or close while the payment runs, and the safe way back. With guard the browser also asks before the page is left (a prompt the browser words itself) until the payment ends. --}}
<aside {{ $attributes->class('flex min-w-0 flex-col gap-action border border-warning bg-surface p-card') }} aria-labelledby="return-guard-heading" @if ($guard) x-data="returnGuard" x-on:payment-finished.window="release" @endif data-return-guard data-armed="{{ $guard ? 'true' : 'false' }}">
    <div class="flex min-w-0 items-start gap-3">
        <x-store.icon name="exclamation-triangle" size="mt-0.5 size-5 text-warning" />
        <div class="flex min-w-0 flex-col gap-title-desc-tight">
            <p id="return-guard-heading" class="type-card-title break-words">{{ __('shopping.return_guard.heading') }}</p>
            <p class="type-body break-words">{{ __('shopping.return_guard.text') }}</p>
        </div>
    </div>
    @if ($returnUrl !== null)
        <x-store.button variant="secondary" :href="$returnUrl" class="max-sm:w-full sm:self-start" data-return-link>{{ $returnLabel ?? __('shopping.return_guard.back') }}</x-store.button>
    @endif
</aside>
