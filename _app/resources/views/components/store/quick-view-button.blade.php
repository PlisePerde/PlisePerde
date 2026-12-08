@props(['product', 'name', 'iconOnly' => false])

{{-- Opens the page's quick view panel (livewire store.quick-view-panel) for one product, named by its public id. --}}
@if ($iconOnly)
    <button type="button" aria-haspopup="dialog" x-data x-on:click="$dispatch('quick-view', { product: $el.dataset.quickViewOpen, trigger: $el })" data-quick-view-open="{{ $product }}" title="{{ __('commerce.quick_view.label') }}" {{ $attributes->class('product-card-tool') }}><x-store.icon name="eye" /><span class="sr-only">{{ __('commerce.quick_view.label') }}: {{ $name }}</span></button>
@else
    <x-store.button variant="secondary" size="sm" aria-haspopup="dialog" x-data x-on:click="$dispatch('quick-view', { product: $el.dataset.quickViewOpen, trigger: $el })" data-quick-view-open="{{ $product }}" :title="__('commerce.quick_view.label')" {{ $attributes }}><x-store.icon name="eye" size="sm" /><span class="card-action-text min-w-0">{{ __('commerce.quick_view.label') }}<span class="sr-only">: {{ $name }}</span></span></x-store.button>
@endif
