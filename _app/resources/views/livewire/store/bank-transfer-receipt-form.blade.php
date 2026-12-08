<div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack">
    @if ($status === 'transfer_received')
        <x-store.alert>{{ __('receipts.store.under_review') }}</x-store.alert>
    @elseif ($status === 'awaiting_transfer' || $status === 'rejected')
        @if ($status === 'rejected')
            <x-store.alert variant="danger">{{ __('receipts.store.rejected') }}@if ($decisionNote) {{ $decisionNote }}@endif</x-store.alert>
        @endif
        <h2 class="type-section-title break-words">{{ __('receipts.store.title') }}</h2>
        <form wire:submit="submitReceipt" class="flex min-w-0 flex-col gap-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
            <x-store.error-summary />
            <x-store.file-uploader name="receipt" :label="__('receipts.store.file')" :hint="__('receipts.store.hint')" :error="$errors->first('receipt') ?: null" :accept="['.pdf', '.jpg', '.jpeg', '.png', '.webp']" :max-bytes="app(\App\Settings\PaymentSettings::class)->receipt_max_kilobytes * 1024" wire:model="receipt" />
            <div class="flex flex-wrap items-start gap-action">
                <x-store.submit-button id="receipt-submit" size="md" target="submitReceipt" :slow-message="__('ds2_checkout.still_processing')">{{ __('receipts.store.upload') }}</x-store.submit-button>
                <x-store.button type="button" variant="secondary" class="max-sm:w-full" wire:click="declarePaid">{{ __('receipts.store.paid') }}</x-store.button>
            </div>
        </form>
        @if ($failure)
            <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
        @endif
    @endif
</div>
