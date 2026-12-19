<x-store.layout :title="$title" robots="index, follow" :description="$summary" :canonical="$canonical" :alternates="$alternates" :markdown-url="$markdownUrl" page-type="page" :seo="$seo" :json-ld="$jsonLd">

    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header :schema="false" :title="$title" :description="$summary" :breadcrumbs="$breadcrumbs" />

    <article class="container-page section-space min-w-0">
        <div class="flex min-w-0 flex-col gap-stack">
            <x-store.content-blocks :blocks="$blocks" />
        </div>
    </article>

    @if ($models !== [])
        {{-- The models sold under the brand, drawn as the home page's model row; the products stay on the model pages (spec 111). --}}
        <x-store.model-rail id="brand-models-heading" class="container-page section-space-bottom" :title="$modelsHeading" :items="$models" data-brand-models />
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
        <p class="container-page section-space-bottom type-caption" data-brand-hub>{{ __('store.brands.all') }}: <x-store.link :href="$hub['url']">{{ $hub['name'] }}</x-store.link></p>
    @endif

    @include('store.partials.related-links', ['type' => 'page', 'id' => $relatedSourceId])

    <x-store.faq :items="$faq" />

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
