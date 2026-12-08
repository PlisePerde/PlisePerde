<x-store.layout :title="$name" :description="$description" :canonical="$canonical" :alternates="$alternates" :markdown-url="$markdownUrl" page-type="page" :seo="$seo" :json-ld="$jsonLd">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="content" :schema="false" :title="$name" :description="$bio" :breadcrumbs="$breadcrumbs" />

    @if ($bioHtml !== null)
        <section class="container-page pt-stack">
            <x-store.prose class="max-w-(--container-prose)">{{ $bioHtml }}</x-store.prose>
        </section>
    @endif

    <section class="container-page section-space">
        <h2 class="sr-only">{{ __('seo.author.posts') }}</h2>
        <x-store.post-list :items="$items" />
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
