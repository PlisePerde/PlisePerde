<x-store.layout :title="__('privacy_request.verified.title')" robots="noindex, nofollow" page-type="privacy-request-verified">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('privacy_request.verified.title')" />

    <section class="container-page section-space">
        @if ($state === 'ask')
            <form method="post" action="{{ url()->current() }}" class="flex max-w-2xl min-w-0 flex-col gap-stack">
                @csrf
                <p class="type-body">{{ __('privacy_request.verified.ask') }}</p>
                <x-store.button type="submit" variant="primary">{{ __('privacy_request.verified.button') }}</x-store.button>
            </form>
        @else
            <x-store.alert variant="info" class="max-w-2xl">{{ $state === 'ok' ? __('privacy_request.verified.ok') : __('privacy_request.verified.bad') }}</x-store.alert>
        @endif
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
