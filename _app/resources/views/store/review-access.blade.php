<x-store.layout :title="__('store.review_access.title')" robots="noindex, nofollow" page-type="review-access">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('store.review_access.title')" :description="__('store.review_access.intro')" />

    <section class="container-page section-space">
        <livewire:store.review-access />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
