<div class="min-w-0" data-order-documents>
    @if ($message)
        <x-store.alert variant="danger">{{ $message }}</x-store.alert>
    @endif
    <ul role="list" class="flex min-w-0 flex-col">
        @include('partials.order-document-row', ['action' => 'downloadConfirmation', 'label' => __('returns.documents.confirmation')])
        @if ($delivered)
            @include('partials.order-document-row', ['action' => 'downloadWarranty', 'label' => __('returns.documents.warranty')])
        @endif
        @if ($hasReceipt)
            @include('partials.order-document-row', ['action' => 'downloadDeliveryReceipt', 'label' => __('returns.documents.delivery_receipt')])
        @endif
    </ul>
</div>
