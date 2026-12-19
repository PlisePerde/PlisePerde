<x-store.layout :title="__('store.cart.title')" robots="noindex, nofollow" page-type="cart">
    <x-store.analytics-event :event="app(\App\Services\Analytics\EcommerceEvents::class)->ofCart('view_cart')" />
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header :title="__('store.cart.title')" :description="__('page_header.descriptions.cart')" />

    <section class="container-page section-space">
        <livewire:store.cart-page />
        <x-store.saved-configurations class="pt-10" />
        <x-store.store-rating class="mx-auto mt-8 max-w-md border border-border p-card-compact text-text-body" />
    </section>

    <x-store.recently-viewed />

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
