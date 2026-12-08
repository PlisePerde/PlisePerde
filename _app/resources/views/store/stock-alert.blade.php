<x-store.layout :title="__('store.stock_alert.title')" robots="noindex, nofollow" page-type="stock-alert">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('store.stock_alert.title')" :description="__('page_header.descriptions.stock_alert')" />

    <section class="container-page section-space flex min-w-0 flex-col gap-group">
        @if ($message)
            <x-store.alert variant="info" class="max-w-2xl">{{ $message }}</x-store.alert>
        @else
            <form method="post" action="{{ url()->current() }}" class="flex max-w-2xl min-w-0 flex-col gap-stack">
                @csrf
                <p class="type-body">{{ __('store.stock_alert.'.$kind.'_title') }}</p>
                <x-store.button type="submit" variant="primary">{{ __('store.stock_alert.'.$kind.'_button') }}</x-store.button>
            </form>
        @endif
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
