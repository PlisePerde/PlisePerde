@props(['name', 'productName', 'url', 'price' => null, 'compareAt' => null, 'image' => null, 'options' => []])

{{-- A product in a dialog of its own (same data as product-card). Lists use quick-view-button with the one server-filled panel instead. --}}
<div {{ $attributes->class('inline-flex') }} data-quick-view>
    <x-store.button variant="secondary" size="sm" aria-haspopup="dialog" x-data x-on:click="$dispatch('open-{{ $name }}', { trigger: $el })">{{ __('commerce.quick_view.label') }}<span class="sr-only">: {{ $productName }}</span></x-store.button>
    <x-store.modal :name="$name" :title="$productName" size="lg">
        <x-store.quick-view-body :product-name="$productName" :url="$url" :price="$price" :compare-at="$compareAt" :image="$image" :options="$options">{{ $slot }}</x-store.quick-view-body>
    </x-store.modal>
</div>
