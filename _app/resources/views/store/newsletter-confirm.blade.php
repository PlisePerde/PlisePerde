<x-store.layout :title="__('newsletter.confirm.title')" robots="noindex, nofollow" page-type="newsletter-confirm">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('newsletter.confirm.title')" :description="__('page_header.descriptions.newsletter_confirm')" />

    <section class="container-page section-space">
        @if ($state === 'ask')
            <form method="post" action="{{ url()->current() }}" class="flex max-w-2xl min-w-0 flex-col gap-stack">
                @csrf
                <p class="type-body">{{ __('newsletter.confirm.ask') }}</p>
                <x-store.button type="submit" variant="primary">{{ __('newsletter.confirm.button') }}</x-store.button>
            </form>
        @else
            <x-store.alert variant="info" class="max-w-2xl">{{ $state === 'done' ? __('newsletter.confirm.done') : __('newsletter.confirm.bad') }}</x-store.alert>
        @endif
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
