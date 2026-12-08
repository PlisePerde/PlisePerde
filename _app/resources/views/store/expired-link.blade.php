<x-store.layout :title="__('storefront_states.expired_link_title')" robots="noindex, nofollow" page-type="error">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('storefront_states.expired_link_title')" />

    <section class="container-page py-10" data-expired-link="verification">
        <x-store.state-panel variant="session-expired" :level="2" :message="__('storefront_states.expired_link_verification')">
            <x-slot:primary>
                <x-store.button variant="primary" :href="$url">{{ __('storefront_states.expired_link_action_verification') }}</x-store.button>
            </x-slot:primary>
        </x-store.state-panel>
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
