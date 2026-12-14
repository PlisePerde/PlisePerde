<x-store.layout :title="__('store.checkout.title')" robots="noindex, nofollow" page-type="checkout">
    <x-store.analytics-event :event="app(\App\Services\Analytics\EcommerceEvents::class)->beginCheckout()" />
    <x-slot:header>
        <x-store.header :minimal="true" />
    </x-slot:header>

    <x-store.page-header :breadcrumbs="[]" :title="__('store.checkout.title')" :description="__('page_header.descriptions.checkout')" />

    <section class="container-page section-space">
        <livewire:store.checkout-page />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
