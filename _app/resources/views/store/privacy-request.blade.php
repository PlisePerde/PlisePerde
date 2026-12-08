<x-store.layout :title="__('privacy_request.form.title')" store-page="privacy.request" robots="noindex, nofollow" page-type="privacy-request">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('privacy_request.form.title')" :description="__('privacy_request.form.intro')" />

    <section class="container-page section-space">
        <livewire:store.privacy-request-form />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
