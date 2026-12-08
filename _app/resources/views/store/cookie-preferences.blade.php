<x-store.layout :title="__('store.cookies.preferences')" store-page="cookie.preferences" robots="noindex, follow">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="legal" :title="__('store.cookies.preferences')" :description="__('page_header.descriptions.cookie_preferences')" />

    <section class="container-page section-space flex min-w-0 flex-col gap-group">
        <livewire:store.cookie-consent :inline="true" />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
