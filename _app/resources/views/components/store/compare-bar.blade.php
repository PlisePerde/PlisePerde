@props(['url', 'max' => null])

@php
    $labels = [
        'summary' => __('commerce.compare.summary'),
        'remove' => __('commerce.compare.remove'),
    ];
@endphp

{{-- The bar of the comparison list: who is selected, a way to drop each, and the way to the table. It shows only while the list has a product, on every screen width. It is the shared bottom bar and yields (data-bar-yields): while another action bar or the cookie banner holds the bottom of the screen it stands at its place in the page. The names stand in one row that scrolls sideways, so the bar stays low; long names take two lines and the full name travels with the remove button and the tooltip. --}}
<x-store.bottom-bar :label="__('commerce.compare.bar_label')" :hide-at-lg="false" x-data="storeCompareBar({{ \Illuminate\Support\Js::from($max ?? config('store.compare_limit')) }}, {{ \Illuminate\Support\Js::from($labels) }})" x-show="! empty" x-cloak data-compare-bar="" data-bar-yields="" {{ $attributes }}>
    <p class="type-eyebrow" aria-live="polite" x-text="summary"></p>
    <ul class="mt-title-desc-tight flex max-w-full gap-2 overflow-x-auto overscroll-x-contain p-0.5">
        <template x-for="item in items" x-bind:key="item.id">
            <li class="flex max-w-full shrink-0 items-center border border-border-subtle">
                <span class="type-body line-clamp-2 min-w-0 max-w-40 break-words ps-3" x-text="item.name" x-bind:title="item.name"></span>
                <x-store.icon-button icon="x-mark" label="{{ __('store.cart.remove') }}" x-bind:aria-label="removeLabel(item)" x-on:click="remove(item.id)" />
            </li>
        </template>
    </ul>
    <x-slot:actions>
        <x-store.button variant="link" class="tap px-1" x-on:click="clear">{{ __('commerce.compare.clear') }}</x-store.button>
        <x-store.button :href="$url" size="sm">{{ __('commerce.compare.open') }}</x-store.button>
    </x-slot:actions>
</x-store.bottom-bar>
