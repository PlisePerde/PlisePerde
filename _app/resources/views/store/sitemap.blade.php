<x-store.layout :title="$title" :description="__('layout.sitemap.intro')" :canonical="$canonical" :alternates="$alternates" store-page="site-map" page-type="content" :json-ld="$jsonLd">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="content" :title="$title" :description="__('layout.sitemap.intro')" :breadcrumbs="$breadcrumbs" :schema="false" />

    <x-store.sitemap-list :sections="$sections" class="container-page section-space" />

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
