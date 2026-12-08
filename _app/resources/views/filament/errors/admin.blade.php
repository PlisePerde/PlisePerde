@php
    $title = __("errors.$code.title");
    // The brand is a setting; when the settings cannot be read (database down) the application name stands in.
    $brand = rescue(static fn (): string => app(\App\Settings\GeneralSettings::class)->brand_name, config('app.name'), false);
    $reference = app(\App\Services\Errors\ErrorReference::class)->value();
    $retryAfter = ($exception ?? null) instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? ($exception->getHeaders()['Retry-After'] ?? null) : null;
    $seconds = (int) ($retryAfter ?? config('store.retry_after_seconds'));
    // The way back stays inside the panel; the stored admin path is read through the one service that knows it.
    $panelPath = '/'.trim(app(\App\Services\Routing\AdminPath::class)->current(), '/').'/';
    // No panel request is booted while an exception is rendered, so the panel's own palette is handed to the styles here.
    \Filament\Support\Facades\FilamentColor::register(\Filament\Facades\Filament::getPanel('admin')->getColors());
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="fi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }} · {{ $brand }}</title>
    <meta name="robots" content="noindex, nofollow">
    @filamentStyles
    @vite('resources/css/filament/admin/theme.css')
</head>
<body class="fi-body">
    <div class="fi-simple-layout" data-admin-error="{{ $code }}">
        <div class="fi-simple-main-ctn">
            <main class="fi-simple-main fi-width-lg">
                <div class="fi-simple-page">
                    <div class="fi-simple-page-content">
                        <header class="fi-simple-header">
                            <h1 class="fi-simple-header-heading">{{ $title }}</h1>
                            <p class="fi-simple-header-subheading">{{ __("errors.$code.description", ['wait' => app(\App\Services\Errors\RetryWait::class)->describe($seconds), 'reference' => $reference]) }}</p>
                        </header>
                        <x-filament::button tag="a" :href="$code === 500 || $code === 419 ? url()->current() : $panelPath">
                            {{ match ($code) { 500 => __('errors.actions.retry'), 419 => __('errors.actions.refresh'), default => __('errors.actions.admin_home') } }}
                        </x-filament::button>
                        <p class="fi-simple-header-subheading">{{ __('errors.label', ['code' => $code]) }}</p>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
