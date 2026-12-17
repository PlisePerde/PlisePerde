@props(['title', 'description' => null, 'canonical' => null, 'robots' => 'index, follow', 'pageType' => 'page', 'alternates' => [], 'hideTabBar' => false, 'jsComponents' => null, 'seo' => null, 'markdownUrl' => null, 'jsonLd' => null, 'storePage' => null, 'article' => null, 'head' => null, 'keywords' => null, 'feedUrl' => null])

@php
    $general = app(\App\Settings\GeneralSettings::class);
    // A page defined in code (contact, site map, appointment, dealer application) keeps its search texts in the admin panel like a fixed route.
    if ($seo === null && in_array($storePage, \App\ValueObjects\SeoTarget::STORE_PAGES, true)) {
        $seo = app(\App\Services\Seo\SeoMetaResolver::class)->resolve(\App\ValueObjects\SeoTarget::storePage($storePage), app()->getLocale(), $pageType, (string) $title, $description);
    }

    $seoTitle = $seo?->title ?? app(\App\Services\Seo\SeoMetaResolver::class)->plainTitle((string) $title, $pageType, app()->getLocale());
    $description = $seo?->description ?? $description ?? app(\App\Services\Seo\SeoMetaResolver::class)->defaultDescription(app()->getLocale(), (string) $title);
    // The resolver composes the final robots value even for pages without SEO fields, so a non-indexable language is noindex everywhere (SEO-01, SEO-19).
    $robots = $seo?->robots ?? app(\App\Services\Seo\SeoMetaResolver::class)->composeRobots($robots, app()->getLocale());

    $markdownUrl ??= app(\App\Services\Seo\MarkdownMirror::class)->utilityUrl(basename(trim(request()->path(), '/')), app()->getLocale());

    if ($storePage !== null) {
        $routeAlternates = app(\App\Services\Seo\RouteAlternates::class);
        $canonical ??= $routeAlternates->canonical($storePage);
        $markdownMirror = app(\App\Services\Seo\MarkdownMirror::class);
        $markdownUrl ??= ! str_contains($robots, 'noindex') && $markdownMirror->hasPage($storePage, app()->getLocale()) ? $markdownMirror->pageUrl($storePage, app()->getLocale()) : null;

        if ($alternates === [] && ! str_contains($robots, 'noindex')) {
            $alternates = $routeAlternates->all($storePage);
        }
    }

    $canonical = $seo?->canonicalOverride ?? $canonical;
    // A page without SEO fields of its own still offers the shop-wide share picture, so a shared link is never picture-less (SEO-32).
    $shareImage = $seo !== null || str_contains((string) $robots, 'noindex') ? $seo?->ogImage : app(\App\Services\Seo\ShareImageResolver::class)->resolve(null, null, app()->getLocale(), $seoTitle);
    $storeHead = app(\App\Services\Seo\StoreHead::class);
    $direction = $storeHead->direction(app()->getLocale());
    // The switcher links the counterparts; a noindex page prints no hreflang set (URL-41).
    $counterparts = $alternates;
    $alternates = str_contains((string) $robots, 'noindex') ? [] : $alternates;
@endphp
<!doctype html>
<html lang="{{ $storeHead->htmlLanguage(app()->getLocale()) }}"@if ($direction) dir="{{ $direction }}"@endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $seoTitle }}</title>
    @if ($description !== null)
        <meta name="description" content="{{ $description }}">
    @endif
    @if ($keywords !== null && $keywords !== '')
        <meta name="keywords" content="{{ $keywords }}">
    @endif
    <meta name="robots" content="{{ $robots }}">
    @if ($canonical !== null)
        <link rel="canonical" href="{{ $canonical }}">
    @endif
    @foreach ($alternates as $hreflang => $href)
        <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
    @endforeach
    @if ($markdownUrl)
        <link rel="alternate" type="text/markdown" href="{{ $markdownUrl }}">
    @endif
    @if ($feedUrl)
        <link rel="alternate" type="application/rss+xml" title="{{ $title }}" href="{{ $feedUrl }}">
    @endif
    @php
        $currentTag = $storeHead->languageTag(app()->getLocale());
        $ogType = $storeHead->openGraphType($pageType);
    @endphp
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $seo?->ogTitle ?? $seoTitle }}">
    @if (($seo?->ogDescription ?? $description) !== null)
        <meta property="og:description" content="{{ $seo?->ogDescription ?? $description }}">
    @endif
    @if ($shareImage !== null)
        <meta property="og:image" content="{{ $shareImage->url }}">
        <meta property="og:image:alt" content="{{ $shareImage->alt }}">
    @endif
    @if ($ogType === 'article' && $article !== null)
        @if ($article['published'] !== null)
            <meta property="article:published_time" content="{{ $article['published'] }}">
        @endif
        @if ($article['modified'] !== null)
            <meta property="article:modified_time" content="{{ $article['modified'] }}">
        @endif
    @endif
    <meta property="og:locale" content="{{ str_replace('-', '_', $currentTag) }}">
    @foreach (array_keys($alternates) as $tag)
        @continue($tag === 'x-default' || $tag === $currentTag)
        <meta property="og:locale:alternate" content="{{ str_replace('-', '_', $tag) }}">
    @endforeach
    <meta name="twitter:card" content="{{ $seo?->twitterCard ?? 'summary_large_image' }}">
    @if ($seo?->twitterTitle !== null)
        <meta name="twitter:title" content="{{ $seo->twitterTitle }}">
    @endif
    @if ($seo?->twitterDescription !== null)
        <meta name="twitter:description" content="{{ $seo->twitterDescription }}">
    @endif
    @if ($seo?->twitterImage !== null)
        <meta name="twitter:image" content="{{ $seo->twitterImage->url }}">
        <meta name="twitter:image:alt" content="{{ $seo->twitterImage->alt }}">
    @endif
    <meta property="og:site_name" content="{{ $general->brand_name }}">
    @if ($canonical !== null)
        <meta property="og:url" content="{{ $canonical }}">
    @endif
    @foreach (app(\App\Services\Seo\SiteVerification::class)->tags() as $verificationName => $verificationCode)
        <meta name="{{ $verificationName }}" content="{{ $verificationCode }}">
    @endforeach
    <meta name="theme-color" content="{{ app(\App\Services\Appearance\BrandColour::class)->primary() }}">
    <x-store.apple-meta :title="$general->brand_name" />
    <link rel="manifest" href="{{ $storeHead->manifestUrl(app()->getLocale()) }}">
    <link rel="icon" href="{{ $storeHead->faviconUrl($general->favicon) }}">
    @if ($appleTouchIcon = $storeHead->appleTouchIconUrl())
        <link rel="apple-touch-icon" href="{{ $appleTouchIcon }}">
    @endif
    @vite(['resources/css/app.css'])
    @if ($themeStylesheet = app(\App\Services\Appearance\BrandColour::class)->stylesheetUrl())
        <link rel="stylesheet" href="{{ $themeStylesheet }}">
    @endif
    @if ($jsonLd)
        <script type="application/ld+json">{!! json_encode(\App\Services\Seo\Schema\SchemaOverrideMerger::merge($jsonLd, $seo?->schemaOverride), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
    @endif
    @vite(['resources/js/app.js'])
    @if (filled($ga4Tag = app(\App\Settings\IntegrationSettings::class)->ga4_measurement_id) && blank(app(\App\Settings\IntegrationSettings::class)->gtm_container_id))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Tag }}" nonce="{{ Vite::cspNonce() }}"></script>
    @endif
    {!! \App\Services\Seo\LivewireHead::styles(Vite::cspNonce()) !!}
    {{ $head }}
</head>
@php
    $categories = app(\App\Services\Store\StoreMenu::class)->categories(1);
    $locale = app()->getLocale();
    $homeUrl = app(\App\Services\Routing\ContentUrl::class)->home();
    $contact = app(\App\Settings\ContactSettings::class);
    $currentPath = \App\Services\Routing\CurrentPath::get();
    $showTabs = $pageType !== 'checkout';
    $tabs = app(\App\Services\Store\ShellTabs::class)->for($pageType, $categories, $cartCount);
    $allCategories = app(\App\Services\Store\StoreMenu::class)->categories(50);
    $activeTab = array_key_first(array_filter($tabs, static fn (array $tab): bool => $tab['active'] ?? false));
    $persistKeys = app(\App\Services\Store\ShellPersistKey::class);
    $appBarKey = $persistKeys->appBar($locale, $general->brand_name, $homeUrl, $general->logo, auth()->check());
    $tabBarKey = $persistKeys->tabBar($locale, $tabs);
    $shareable = in_array($pageType, config('pwa.unshareable_page_types'), true) ? 'no' : 'yes';
@endphp
<body @class(['flex min-h-screen min-h-dvh flex-col bg-surface text-text-strong', 'shell-body-end' => $showTabs]) data-page-type="{{ $pageType }}" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" data-shareable="{{ $shareable }}" data-active-tab="{{ $activeTab }}" data-authenticated="{{ auth()->check() ? 1 : 0 }}" data-install-dismiss-days="{{ app(\App\Settings\AppearanceSettings::class)->install_prompt_dismiss_days }}" data-app-agent="{{ config('app_shell.agent_token') }}" data-app-device-url="{{ route('app-device.store') }}" @unless (app(\App\Settings\AppearanceSettings::class)->tv_mode_enabled) data-tv-off @endunless data-locale="{{ app()->getLocale() }}" data-favorites-toggle-url="{{ route('favorites.toggle') }}" data-favorites-sync-url="{{ route('favorites.sync') }}" data-worker-url="{{ route('pwa.worker') }}" data-i18n="{{ app(\App\Services\Localization\JsTranslations::class)->attribute($jsComponents) }}">
    <x-store.skip-links />
    {{-- Early in the document so the banner is the first region the keyboard reaches (accessibility.md); it is fixed to the bottom. --}}
    @persist($persistKeys->cookieConsent($locale))
        <livewire:store.cookie-consent />
    @endpersist
    @php($announcement = app(\App\Services\Store\AnnouncementBar::class)->current(app()->getLocale()))
    @if ($announcement !== null)
        <x-store.announcement-bar :left="$announcement['text']" :href="$announcement['url']" :phone="$contact->phone_display" :phone-e164="$contact->phone_e164" :dismissible="app(\App\Settings\AppearanceSettings::class)->announcement_dismissible" />
    @endif
    @persist($appBarKey)
        <x-store.app-bar :title="$general->brand_name" :home-url="$homeUrl" :cart-count="$cartCount" />
    @endpersist
    <x-store.shell-menu :menu="app(\App\Services\Store\StoreNavigation::class)->header()" :categories="$allCategories" />
    <x-store.language-layer :alternates="$counterparts" />
    {{ $header ?? '' }}
    <main id="main" tabindex="-1" class="min-w-0 flex-1 focus:outline-none">
        {{ $slot }}
        {{-- Every page whose product cards offer a quick view and comparison gets both here, so no such page can miss them. --}}
        @if (array_intersect([$pageType, $storePage ?? null], config('store.compare_page_types')) !== [])
            <div class="contents" data-main-overlay>
                <livewire:store.quick-view-panel />
                <x-store.compare-bar :url="app(\App\Services\Routing\StorePages::class)->path('compare', app()->getLocale())" />
            </div>
        @endif
    </main>
    {{-- Announces the new page after wire:navigate moved the focus (accessibility.md). --}}
    <p data-route-announcer class="sr-only" aria-live="polite"></p>
    {{ $footer ?? '' }}
    @if ($showTabs)
        @persist($persistKeys->miniCart($locale))
            <div class="lg:hidden"><livewire:store.mini-cart :phone="true" /></div>
        @endpersist
        @if ($allCategories !== [])
            <x-store.category-sheet :name="\App\Services\Store\ShellTabs::CATEGORY_SHEET" :categories="$allCategories" />
        @endif
        @persist($tabBarKey)
            <x-store.tab-bar :items="$tabs" />
        @endpersist
    @endif
    <x-store.toast />
    <x-store.back-to-top />
    @if ($showTabs)
        <x-store.locale-suggestion />
    @endif
    @include('partials.app-status')
    <x-store.update-prompt />
    <x-store.install-prompt />
    {!! \App\Services\Seo\LivewireHead::scripts(Vite::cspNonce()) !!}
</body>
</html>
