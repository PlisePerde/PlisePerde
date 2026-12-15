@props(['title', 'heading' => null, 'withScripts' => false])

@php
    $locale = app()->getLocale();
    $contact = app(\App\Services\Errors\ErrorContact::class)->resolve();
    // The brand is a setting (BRM-01); the configured name only stands in when the settings cannot be read.
    $brand = rescue(static fn (): string => app(\App\Settings\GeneralSettings::class)->brand_name, config('app.name'), false);
    // This shell must render even when the database is the reason for the error, so the language home falls back to the configured root.
    $homePath = rescue(static fn (): string => app(\App\Services\Routing\ContentUrl::class)->home(), config('store.home_path'), false);
    $logo = rescue(static fn (): ?string => app(\App\Services\Seo\StoreHead::class)->brandFileUrl(app(\App\Settings\GeneralSettings::class)->logo), null, false);
@endphp
<!doctype html>
<html lang="{{ app(\App\Services\Seo\StoreHead::class)->htmlLanguage($locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }} · {{ $brand }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ app(\App\Services\Appearance\BrandColour::class)->primary() }}">
    <x-store.apple-meta :title="$brand" />
    @vite($withScripts ? ['resources/css/app.css', 'resources/js/app.js'] : ['resources/css/app.css'])
    @if ($themeStylesheet = app(\App\Services\Appearance\BrandColour::class)->stylesheetUrl())
        <link rel="stylesheet" href="{{ $themeStylesheet }}">
    @endif
</head>
<body class="flex min-h-screen min-h-dvh flex-col bg-surface text-text-strong">
    <header class="border-b border-border bg-surface">
        <div class="container-page flex items-center justify-between gap-4 py-2">
            <a href="{{ $homePath }}" class="tap type-card-title inline-flex min-h-11 min-w-0 items-center gap-2 break-words">
                @if ($logo !== null)
                    <img src="{{ $logo }}" alt="{{ $brand }}" @if (filled($brand)) title="{{ $brand }}" @endif width="192" height="32" class="h-9.5 w-auto max-w-48 object-contain">
                @else
                    <span aria-hidden="true" class="size-3 shrink-0 bg-action-primary"></span>{{ $brand }}
                @endif
            </a>
        </div>
    </header>
    <main id="main" class="min-w-0 flex-1">
        {{-- The same page header as every storefront page (PH-13); no path, and nothing in it reads the database. --}}
        <x-store.page-header :title="$heading ?? $title" :breadcrumbs="[]" :schema="false" />
        <div class="container-page min-w-0">{{ $slot }}</div>
    </main>
    <footer class="border-t border-border bg-surface-muted">
        <div class="container-page flex flex-wrap items-center justify-between gap-action py-stack text-sm break-words text-text-body">
            <p>{{ $brand }}</p>
            @if ($contact !== null)
                <p class="flex flex-wrap gap-x-6 gap-y-1">
                    <a href="tel:{{ $contact['phone_e164'] }}" class="tap inline-flex min-h-11 items-center underline">{{ $contact['phone_display'] }}</a>
                    <a href="{{ app(\App\Services\Messaging\WhatsAppChatLink::class)->to($contact['whatsapp_e164']) }}" class="tap inline-flex min-h-11 items-center underline">{{ __('errors.actions.whatsapp') }}</a>
                </p>
            @endif
        </div>
    </footer>
</body>
</html>
