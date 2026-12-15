<div class="min-w-0" data-order-documents>
    <ul role="list" class="flex min-w-0 flex-col">
        @foreach ($documents as $document)
            @include('partials.order-document-row', ['action' => 'download('.(int) $document->id.')', 'label' => __('store.legal.documents.'.$document->code_key)])
        @endforeach
    </ul>
    @if ($failure)
        <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
    @endif
</div>
