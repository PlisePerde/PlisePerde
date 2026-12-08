<x-store.layout :title="__('store.lookup.title')" robots="noindex, nofollow" page-type="order-lookup">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('store.lookup.title')" :description="__('store.lookup.intro')" />

    @if (session('order_link_expired'))
        <div class="container-page pt-stack">
            <x-store.alert data-link-expired>{{ __('order_states.link_expired') }}</x-store.alert>
        </div>
    @endif

    <section class="container-page section-space">
        <livewire:store.order-lookup />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
