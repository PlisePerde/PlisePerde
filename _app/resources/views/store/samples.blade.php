<x-store.layout :title="__('samples.title')" :description="__('samples.intro')" store-page="samples" page-type="content">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="content" :title="__('samples.title')" :description="__('samples.intro')" />

    <section class="container-page section-space">
        <livewire:store.fabric-sample-catalog />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
