<x-store.layout :title="__('store.recover.expired_title')" robots="noindex, nofollow" page-type="recover-cart">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('store.recover.expired_title')" />

    <section class="container-page py-10">
        <x-store.state-panel variant="session-expired" :level="2" :message="__('store.recover.expired_text')">
            <x-slot:primary>
                <x-store.button variant="primary" :href="app(\App\Services\Routing\ContentUrl::class)->home()">{{ __('store.recover.home') }}</x-store.button>
            </x-slot:primary>
        </x-store.state-panel>
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
