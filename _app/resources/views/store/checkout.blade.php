<x-store.layout :title="__('store.checkout.title')" robots="noindex, nofollow" page-type="checkout">
    <x-store.analytics-event :event="app(\App\Services\Analytics\EcommerceEvents::class)->beginCheckout()" />
    <x-slot:header>
        <x-store.header :minimal="true" />
    </x-slot:header>

    <x-store.page-header :breadcrumbs="[]" :title="__('store.checkout.title')" :description="__('page_header.descriptions.checkout')">
        @guest
            <x-slot:aside>
                <p class="type-body">{{ __('ds2_checkout.have_account') }} <x-store.link :href="app(\App\Services\Routing\CustomerPanelPaths::class)->signIn()" class="font-semibold underline">{{ __('ds2_checkout.sign_in') }}</x-store.link></p>
            </x-slot:aside>
        @endguest
    </x-store.page-header>

    <section class="checkout-split section-space-bottom">
        <livewire:store.checkout-page />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
