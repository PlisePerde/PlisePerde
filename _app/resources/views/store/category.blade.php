<x-store.layout :title="$name" :description="$description" :canonical="$canonical" :alternates="$alternates" page-type="category" :seo="$seo" :markdown-url="$markdownUrl" :json-ld="$jsonLd">

    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header :schema="false" :title="$name" :description="$description" :breadcrumbs="$breadcrumbs" />

    <x-store.subcategory-tiles :categories="$subcategories" />

    <livewire:store.category-page :category-id="$categoryId" :base-path="$basePath" />

    @if (filled($lowerText))
        <section class="container-page section-space-bottom" data-category-text>
            <x-store.prose>{{ \App\Services\Content\RichText::render($lowerText) }}</x-store.prose>
        </section>
    @endif

    <x-store.recently-viewed />

    @include('store.partials.related-links', ['type' => 'category', 'id' => $categoryId])

    <x-store.faq :items="$faq" />

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
