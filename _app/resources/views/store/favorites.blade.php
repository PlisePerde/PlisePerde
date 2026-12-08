<x-store.layout :title="__('store.favorites.title')" store-page="favorites" robots="noindex, follow" page-type="favorites">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('store.favorites.title')" :description="__('page_header.descriptions.favorites')" />

    <section class="container-page section-space flex min-w-0 flex-col gap-group">
        <livewire:store.saved-products kind="favorites" />
        <livewire:store.saved-products kind="recent" />
        <x-store.saved-configurations />
        <noscript><p>{{ __('store.favorites.needs_script') }}</p></noscript>
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
