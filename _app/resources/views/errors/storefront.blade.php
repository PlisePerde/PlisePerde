@php
    $locale = app()->getLocale();
    $title = ($exception ?? null) instanceof \App\Exceptions\Store\TranslationUnavailableException ? __('errors.unavailable.title') : __("errors.$code.title");
    $pages = app(\App\Services\Routing\StorePages::class);
    $missing = in_array($code, [404, 410], true);
    $categories = $missing ? app(\App\Services\Store\StoreMenu::class)->categories(8) : [];
    $goneProducts = $code === 410 ? request()->attributes->get(\App\Http\Controllers\Store\ResolveContentController::GONE_PRODUCTS, []) : [];
    $similar = $missing ? app(\App\Services\Errors\SimilarPages::class)->for(request(), $locale) : [];
    $popular = $missing ? app(\App\Services\Search\PopularSearches::class)->for($locale, 6) : [];
    $contact = $missing ? app(\App\Services\Errors\ErrorContact::class)->resolve() : null;
    $help = [
        ['key' => 'measure', 'url' => $categories[0]['url'] ?? null],
        ['key' => 'showroom', 'url' => $pages->url('appointment.request')],
        ['key' => 'whatsapp', 'url' => $contact !== null ? app(\App\Services\Messaging\WhatsAppChatLink::class)->to($contact['whatsapp_e164']) : null],
    ];
    $help = array_filter($help, static fn (array $item): bool => $item['url'] !== null);
@endphp
<x-store.layout :title="$title" :canonical="null" robots="noindex, nofollow" page-type="error">
    <x-slot:header>
        <x-store.header :live-search="false" />
    </x-slot:header>

    <div class="container-page section-space flex min-w-0 flex-col gap-section">
        @include('errors.partials.panel')

        @if ($code === 404 && ($defaultLanguageUrl = app(\App\Services\Errors\DefaultLanguageLink::class)->for(request(), $locale)) !== null)
            <p data-default-language><a href="{{ $defaultLanguageUrl }}" hreflang="{{ app(\App\Services\Localization\Locales::class)->default()->language_tag }}" class="tap inline-flex min-h-11 items-center break-words underline">{{ __('storefront_states.error_default_language') }}</a></p>
        @endif

        @if ($code === 404 && ($availableLanguages = app(\App\Services\Errors\AvailableLanguageLinks::class)->for(request(), $locale)) !== [])
            <section aria-labelledby="error-languages" class="flex min-w-0 flex-col gap-title-desc" data-available-languages>
                <h2 id="error-languages" class="type-section-title">{{ __('storefront_states.error_available_languages') }}</h2>
                <ul class="flex flex-wrap gap-stack">
                    @foreach ($availableLanguages as $language)
                        <li><a href="{{ $language['url'] }}" hreflang="{{ $language['tag'] }}" class="tap inline-flex min-h-11 items-center underline">{{ $language['name'] }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($goneProducts !== [])
            <section aria-labelledby="error-products" class="flex min-w-0 flex-col gap-group" data-gone-products>
                <h2 id="error-products" class="type-section-title break-words">{{ __('store.specs.similar') }}</h2>
                <x-store.grid>
                    @foreach ($goneProducts as $card)
                        @php
                            // Without the product's public id the card offers no favourite button here.
                            $plain = ['publicId' => null] + $card;
                        @endphp
                        <li><x-store.product-card :card="$plain" :from-price="true" /></li>
                    @endforeach
                </x-store.grid>
            </section>
        @endif

        @if ($missing)
            <section aria-labelledby="error-search" class="flex min-w-0 flex-col gap-group">
                <h2 id="error-search" class="type-section-title break-words">{{ __('errors.not_found.search_title') }}</h2>
                <p class="type-description">{{ __('errors.not_found.search_hint') }}</p>
                <livewire:store.search-box />
                @if ($popular !== [])
                    <ul role="list" class="flex flex-wrap gap-2" aria-label="{{ __('errors.not_found.popular') }}">
                        @foreach ($popular as $term)
                            <li class="min-w-0"><x-store.chip :href="$pages->url('search', ['q' => $term])">{{ $term }}</x-store.chip></li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($similar !== [])
                <section aria-labelledby="error-similar" class="flex min-w-0 flex-col gap-group">
                    <h2 id="error-similar" class="type-section-title break-words">{{ __('errors.not_found.similar') }}</h2>
                    <ul role="list" class="card-grid grid grid-cols-1 sm:grid-cols-2">
                        @foreach ($similar as $item)
                            <li class="card-tile min-w-0"><x-store.link :href="$item['url']" class="tap type-card-title flex min-h-11 min-w-0 items-center justify-between gap-action p-card hover:text-action-primary"><span class="min-w-0 break-words">{{ $item['name'] }}</span><x-store.icon name="arrow-right" size="sm" /></x-store.link></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($categories !== [])
                <section aria-labelledby="error-categories" class="flex min-w-0 flex-col gap-group">
                    <h2 id="error-categories" class="type-section-title break-words">{{ __('errors.not_found.categories') }}</h2>
                    <x-store.grid class="lg:grid-cols-4">
                        @foreach ($categories as $index => $category)
                            <li class="min-w-0"><x-store.category-card :name="$category['name']" :url="$category['url']" :number="sprintf('%02d', $index + 1)" /></li>
                        @endforeach
                    </x-store.grid>
                </section>
            @endif

            <section aria-labelledby="error-help" class="flex min-w-0 flex-col gap-group">
                <h2 id="error-help" class="type-section-title break-words">{{ __('errors.not_found.help') }}</h2>
                <ul role="list" class="card-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($help as $item)
                        <li class="card-tile min-w-0">
                            <x-store.link :href="$item['url']" :mark="false" class="tap flex h-full min-w-0 flex-col gap-title-desc-tight p-card hover:text-action-primary">
                                <span class="type-card-title break-words">{{ __('errors.not_found.'.$item['key'].'.title') }}@include('partials.external-mark', ['url' => $item['url']])</span>
                                <span class="type-description">{{ __('errors.not_found.'.$item['key'].'.text') }}</span>
                            </x-store.link>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
