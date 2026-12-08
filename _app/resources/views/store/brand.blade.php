<x-store.layout :title="$title" robots="index, follow" :description="$summary" :canonical="$canonical" :alternates="$alternates" :markdown-url="$markdownUrl" page-type="page" :seo="$seo" :json-ld="$jsonLd">

    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="content" :schema="false" :title="$title" :description="$summary" :breadcrumbs="$breadcrumbs">
        <x-store.contact-actions />
    </x-store.page-header>

    <article class="container-page section-space min-w-0">
        <div class="flex min-w-0 flex-col gap-stack">
            <x-store.content-blocks :blocks="$blocks" />
        </div>
    </article>

    @if ($cards !== [])
        <section class="container-page section-space-bottom" aria-labelledby="brand-products-heading" data-brand-products>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="$productsHeading" :level="2" id="brand-products-heading" />
                <x-store.grid>
                    @foreach ($cards as $card)
                        <li><x-store.product-card :card="$card" /></li>
                    @endforeach
                </x-store.grid>
            </div>
        </section>
    @endif

    @if ($others !== [])
        <section class="container-page section-space-bottom" aria-labelledby="brand-others-heading" data-brand-others>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('store.brands.others')" :level="2" id="brand-others-heading" />
                <ul class="flex flex-wrap gap-2">
                    @foreach ($others as $other)
                        <li><x-store.chip :href="$other['path']">{{ $other['name'] }}</x-store.chip></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($hub !== null)
        <p class="container-page section-space-bottom type-caption" data-brand-hub>{{ __('store.brands.all') }}: <x-store.link class="underline" :href="$hub['url']">{{ $hub['name'] }}</x-store.link></p>
    @endif

    @include('store.partials.related-links', ['type' => 'page', 'id' => $relatedSourceId])

    <x-store.faq :items="$faq" />

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
