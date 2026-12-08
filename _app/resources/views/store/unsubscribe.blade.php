<x-store.layout :title="__('store.unsubscribe.title')" robots="noindex, nofollow" page-type="unsubscribe">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('store.unsubscribe.title')" :description="__('page_header.descriptions.unsubscribe')" />

    <section class="container-page section-space flex min-w-0 flex-col gap-group">
        @if ($done)
            <x-store.alert variant="success" class="max-w-2xl">{{ $invitesOnly ? __('review_mail.optout.done') : __('store.unsubscribe.done') }}</x-store.alert>
        @else
            <form method="post" action="{{ url()->full() }}" class="flex max-w-2xl min-w-0 flex-col gap-stack">
                @csrf
                <p class="type-body">{{ $invitesOnly ? __('review_mail.optout.question') : __('store.unsubscribe.question') }}</p>
                <x-store.button type="submit" variant="primary">{{ __('store.unsubscribe.button') }}</x-store.button>
            </form>
        @endif
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
