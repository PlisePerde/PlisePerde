<x-store.layout :title="__('store.dealer.title')" store-page="dealer.application" page-type="dealer-application">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('store.dealer.title')" :description="__('store.dealer.intro')" />

    <section class="container-page section-space">
        <livewire:store.dealer-application-form />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
