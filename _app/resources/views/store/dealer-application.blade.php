<x-store.layout :title="$title" :canonical="$canonical" :alternates="$alternates" :json-ld="$jsonLd" store-page="dealer.application" page-type="dealer-application">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="form" :title="$title" :description="__('store.dealer.intro')" :breadcrumbs="$breadcrumbs" :schema="false" />

    <section class="container-page section-space">
        <livewire:store.dealer-application-form />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
