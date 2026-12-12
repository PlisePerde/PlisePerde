<x-store.layout :title="$title" :canonical="$canonical" :alternates="$alternates" :json-ld="$jsonLd" store-page="appointment.request" page-type="appointment">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="form" :title="$title" :description="__('store.appointment.intro')" :breadcrumbs="$breadcrumbs" :schema="false">
        @if (($provinces = app(\App\Services\Services\ServiceArea::class)->provinces()) !== [])
            <p class="type-body break-words" data-service-area>{{ __('storefront_states.service_area', ['provinces' => implode(', ', array_map(static fn (\App\Models\Province $province): string => $province->name, $provinces))]) }}</p>
        @endif
    </x-store.page-header>

    <section class="container-page section-space">
        <livewire:store.appointment-form />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
