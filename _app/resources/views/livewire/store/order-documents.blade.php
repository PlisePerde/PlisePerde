<div class="flex min-w-0 flex-col gap-title-desc border-t border-border pt-stack" data-order-documents>
    <h2 class="type-section-title break-words">{{ __('order_page.summary.documents') }}</h2>
    <ul role="list" class="flex flex-wrap gap-action">
        @foreach ($documents as $document)
            <li class="max-sm:w-full"><x-store.button type="button" variant="secondary" class="max-sm:w-full" wire:click="download({{ (int) $document->id }})">{{ __('store.legal.documents.'.$document->code_key) }} (PDF)</x-store.button></li>
        @endforeach
    </ul>
    @if ($failure)
        <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
    @endif
</div>
