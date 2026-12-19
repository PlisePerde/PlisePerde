<x-store.layout :title="$brand" :description="$slogan" :canonical="$canonical" :alternates="$alternates" page-type="home" :seo="$seo" :markdown-url="$markdownUrl" :json-ld="$jsonLd" :robots="$robots ?? 'index, follow'">

    <x-slot:header>
        <x-store.header :home-url="$homeUrl" :alternates="$alternates" />
    </x-slot:header>

    <div class="full-bleed-scope">
    <div class="container-page section-space-bottom min-w-0 pt-stack">
        @if ($blocks !== null)
            @include('store.home-blocks')
        @else
            <x-store.home-slider :slider="$slider" class="full-bleed -mt-stack" />
            @if ($ticker !== [])
                @include('store.home-blocks.ticker', ['block' => ['items' => $ticker]])
            @endif

            {{-- The default page is the same blocks an editor builds with, numbered in the order they appear. --}}
            @php
                $locale = app()->getLocale();
                $finderBlock = app(\App\Services\Content\FabricFinderDefaults::class)->block($locale);
                $finder = $finderBlock === null ? null : app(\App\Services\Store\FabricFinderPicks::class)->resolve($finderBlock, $locale);
                $defaults = array_values(array_filter([
                    $categories === [] ? null : ['type' => 'categories', 'items' => $categories],
                    $newArrivals === [] ? null : ['type' => 'products', 'cards' => $newArrivals],
                    $finder === null ? null : ['type' => \App\Services\Content\HomeFabricFinder::TYPE] + $finder,
                    \App\Services\Content\DefaultHomeLayout::steps($locale),
                    \App\Services\Content\DefaultHomeLayout::features($locale),
                    $reviews,
                    $categories === [] ? null : \App\Services\Content\DefaultHomeLayout::callToAction($locale, $categories[0]['url']),
                ]));
            @endphp
            @foreach ($defaults as $index => $block)
                @include('store.home-blocks.'.$block['type'], ['block' => $block, 'number' => sprintf('%02d', $index + 1)])
            @endforeach
        @endif

        @include('store.partials.page-faq', ['count' => count($faq), 'askedOn' => '/'.ltrim((string) parse_url($canonical, PHP_URL_PATH), '/'), 'target' => \App\ValueObjects\SeoTarget::route(\App\ValueObjects\SeoTarget::ROUTE_HOME)->key()])
        @foreach ($blocks ?? [] as $index => $block)
            @continue($block['type'] !== 'article')
            @include('store.home-blocks.article', ['block' => $block, 'number' => sprintf('%02d', $index + 1)])
        @endforeach
    </div>
    </div>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
