<x-store.layout :title="$title" :description="$summary" :seo="$seo" :canonical="$canonical" :alternates="$alternates" store-page="store.reviews" :markdown-url="$markdownUrl" page-type="store-reviews" :json-ld="$jsonLd">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="content" :schema="false" :title="$title" :description="$summary" :breadcrumbs="$breadcrumbs" />

    @if ($blocks !== [])
        <article class="container-page section-space-bottom min-w-0">
            <x-store.content-blocks :blocks="$blocks" />
        </article>
    @endif

    <section class="container-page section-space" aria-labelledby="store-reviews-heading">
        <div class="flex min-w-0 flex-col gap-group">
            <x-store.title-block :title="__('store.info_pages.reviews')" :level="2" id="store-reviews-heading" />
            <livewire:store.store-review-list />
        </div>
    </section>

    <x-store.faq :items="$faq" />

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
