<x-store.layout :title="__('store.review_form.title_page')" robots="noindex, nofollow" page-type="review-form">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="form" :title="__('store.review_form.title_page')" :description="__('page_header.descriptions.review_form')" />

    <section class="container-page section-space flex min-w-0 flex-col gap-group">
        <livewire:store.review-form :order-id="$orderId" :expires="$expires" />
        <livewire:store.store-review-form :order-id="$orderId" :expires="$expires" />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
