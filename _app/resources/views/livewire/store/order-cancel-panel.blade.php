<div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack" data-order-cancel>
    @if ($message)
        <x-store.alert :variant="$failed ? 'danger' : 'info'">{{ $message }}</x-store.alert>
    @endif

    @if ($canReturn)
        <x-store.button type="button" variant="primary" class="w-full sm:w-auto sm:self-start" wire:click="returnToCart" data-return-to-cart>{{ __('checkout_flow.return_to_cart') }}</x-store.button>
    @endif

    @if ($action === 'cancel')
        @if ($confirming)
            <div role="alertdialog" aria-label="{{ __('store.order_page.cancel') }}" class="flex min-w-0 flex-col gap-action border border-border-subtle p-card" data-order-cancel-confirm>
                <p class="type-body">{{ __('store.order_page.cancel_confirm') }}</p>
                @if ($transferReported)
                    <x-store.alert variant="danger">{{ __('store.order_page.cancel_receipt_warning') }}</x-store.alert>
                @endif
                <div class="flex flex-wrap gap-action">
                    <x-store.button type="button" variant="primary" class="max-sm:w-full" wire:click="cancel">{{ __('store.order_page.cancel_yes') }}</x-store.button>
                    <x-store.button type="button" variant="ghost" class="max-sm:w-full" wire:click="keepOrder">{{ __('store.order_page.cancel_keep') }}</x-store.button>
                </div>
            </div>
        @else
            <x-store.button type="button" variant="secondary" class="w-full sm:w-auto sm:self-start" wire:click="askCancel">{{ __('store.order_page.cancel') }}</x-store.button>
        @endif
    @elseif ($action === 'request')
        <h2 class="type-section-title break-words">{{ __('store.order_page.cancel_request_title') }}</h2>
        <form wire:submit="requestCancellation" class="flex min-w-0 flex-col gap-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
            <x-store.error-summary />
            <x-store.field name="reason" :label="__('store.order_page.cancel_reason')" :error="$errors->first('reason') ?: null">
                <x-store.textarea name="reason" wire:model="reason" rows="3" maxlength="500" :error="$errors->first('reason') ?: null" />
            </x-store.field>
            <x-store.submit-button id="cancel-request-submit" variant="secondary" size="md" target="requestCancellation" :slow-message="__('ds2_checkout.still_processing')">{{ __('store.order_page.cancel_request') }}</x-store.submit-button>
        </form>
    @elseif ($action === 'requested')
        <x-store.alert>{{ __('store.order_page.cancel_pending') }}</x-store.alert>
    @endif
</div>
