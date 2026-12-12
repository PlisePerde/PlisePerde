<x-store.layout :title="$title" :description="$description" :canonical="$canonical" :alternates="$alternates" :markdown-url="$markdownUrl" :json-ld="$jsonLd" :seo="$seo" page-type="legal">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="legal" :schema="false" :breadcrumbs="$breadcrumbs" :title="$title" :description="$description" />

    <section class="container-page section-space min-w-0" aria-labelledby="legal-group-heading" data-legal-group>
        <div class="flex min-w-0 flex-col gap-group">
            <x-store.title-block :title="__('store.legal.group_heading')" :level="2" id="legal-group-heading" />
            <x-store.grid>
                @foreach ($cards as $card)
                    <li class="flex min-w-0 *:flex-1"><x-store.service-card :title="$card['label']" :summary="$card['description']" :href="$card['url']" :link-label="__('store.legal.group_open')" /></li>
                @endforeach
            </x-store.grid>
        </div>
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>