<x-store.layout :title="__('product_compare.title')" store-page="compare" page-type="compare">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header :title="__('product_compare.title')" :description="__('page_header.descriptions.compare')" />

    <section class="container-page section-space flex min-w-0 flex-col gap-group">
        <livewire:store.comparison-table />
        <noscript><p>{{ __('product_compare.needs_script') }}</p></noscript>
    </section>

    @include('store.partials.page-guide', ['page' => 'compare'])

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
