<x-store.layout :title="__('finder.title')" :description="__('finder.intro')" store-page="finder" page-type="content">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="content" :title="__('finder.title')" :description="__('finder.intro')" />

    <section class="container-page section-space">
        <livewire:store.product-finder-page />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
