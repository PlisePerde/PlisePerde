@php
    $locale = app()->getLocale();
    $page = app(\App\Services\Maintenance\MaintenancePage::class)->resolve($locale, $exception ?? null);
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('errors.503.title') }} · {{ $page['brand'] }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="only light">
    <meta name="theme-color" content="{{ app(\App\Services\Appearance\BrandColour::class)->primary() }}">
    <x-store.apple-meta :title="$page['brand']" />
    @vite('resources/css/app.css')
    @if ($themeStylesheet = app(\App\Services\Appearance\BrandColour::class)->stylesheetUrl())
        <link rel="stylesheet" href="{{ $themeStylesheet }}">
    @endif
</head>
<body class="blueprint flex min-h-screen min-h-dvh flex-col text-text-strong">
    <header class="border-b border-border bg-surface">
        <div class="container-page flex items-center justify-between gap-4 py-4">
            <p class="type-card-title">{{ $page['brand'] }}</p>
            <p class="type-eyebrow">{{ __('maintenance.status_value') }}</p>
        </div>
    </header>
    <main id="main" class="container-page flex flex-1 items-center py-12 md:py-20">
        <div class="relative w-full border border-border bg-surface">
            <x-store.corner-marks />
            <div class="grid md:grid-cols-3">
                <section class="flex flex-col items-start gap-5 p-8 md:col-span-2 md:p-12">
                    <p class="type-eyebrow">{{ __('maintenance.number') }} / {{ __('maintenance.label') }}</p>
                    <h1 class="type-page-title break-words">{{ __('errors.503.title') }}</h1>
                    <p class="max-w-xl text-text-body">{{ $page['message'] ?? __('errors.503.description') }}</p>
                    <p class="max-w-xl type-body text-text-muted">{{ __('maintenance.orders_safe') }}</p>
                </section>
                <dl class="border-t border-border md:border-t-0 md:border-s">
                    <div class="flex flex-col gap-1 border-b border-border p-6">
                        <dt class="type-eyebrow">{{ __('maintenance.status_label') }}</dt>
                        <dd class="type-label">{{ __('maintenance.status_value') }}</dd>
                    </div>
                    @if ($page['return_at'] !== null)
                        <div class="flex flex-col gap-1 border-b border-border p-6">
                            <dt class="type-eyebrow">{{ __('maintenance.return_label') }}</dt>
                            <dd class="type-label"><time datetime="{{ $page['return_at_iso'] }}">{{ $page['return_at'] }}</time></dd>
                        </div>
                    @endif
                    <div class="flex flex-col gap-1 p-6">
                        <dt class="type-eyebrow">{{ __('maintenance.retry_label') }}</dt>
                        <dd class="type-label">{{ trans_choice('maintenance.retry_value', $page['retry_minutes'], ['minutes' => $page['retry_minutes']]) }}</dd>
                    </div>
                </dl>
            </div>
            @if ($page['contact'] !== null)
                <section class="flex flex-col gap-4 border-t border-border p-8 md:flex-row md:items-center md:justify-between md:px-12">
                    <h2 class="type-section-title">{{ __('maintenance.contact_label') }}</h2>
                    <div class="flex flex-wrap gap-3">
                        <x-store.button variant="primary" href="tel:{{ $page['contact']['phone_e164'] }}">{{ __('errors.actions.call') }} {{ $page['contact']['phone_display'] }}</x-store.button>
                        <x-store.button variant="secondary" :href="app(\App\Services\Messaging\WhatsAppChatLink::class)->to($page['contact']['whatsapp_e164'])">{{ __('errors.actions.whatsapp') }}</x-store.button>
                        @if ($page['contact']['email'] !== '')
                            <x-store.button variant="secondary" href="mailto:{{ $page['contact']['email'] }}">{{ __('errors.actions.email') }}</x-store.button>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </main>
    <footer class="border-t border-border bg-surface">
        <div class="container-page flex flex-wrap items-center justify-between gap-3 py-4 type-caption">
            <p>{{ $page['brand'] }}</p>
            <p>
                <span class="type-eyebrow">{{ __('maintenance.staff_label') }}</span>
                <a class="tap ms-2 type-label text-action-primary hover:text-action-primary-hover" href="{{ $page['sign_in_path'] }}" rel="nofollow">{{ __('maintenance.staff_sign_in') }}</a>
            </p>
        </div>
    </footer>
</body>
</html>
