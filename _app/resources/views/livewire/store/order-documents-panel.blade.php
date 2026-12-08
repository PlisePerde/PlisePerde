<div class="flex min-w-0 flex-col gap-title-desc border-t border-border pt-stack" data-order-documents>
    <h2 class="type-section-title break-words">{{ __('returns.documents.title') }}</h2>
    @if ($message)
        <x-store.alert variant="danger">{{ $message }}</x-store.alert>
    @endif
    <div class="flex flex-wrap gap-action">
        <x-store.button type="button" variant="secondary" class="max-sm:w-full" wire:click="downloadConfirmation">{{ __('returns.documents.confirmation') }}</x-store.button>
        @if ($delivered)
            <x-store.button type="button" variant="secondary" class="max-sm:w-full" wire:click="downloadWarranty">{{ __('returns.documents.warranty') }}</x-store.button>
        @endif
        @if ($hasReceipt)
            <x-store.button type="button" variant="secondary" class="max-sm:w-full" wire:click="downloadDeliveryReceipt">{{ __('returns.documents.delivery_receipt') }}</x-store.button>
        @endif
    </div>
</div>
