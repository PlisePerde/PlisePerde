@php
    $status = (int) ($code ?? trim($__env->yieldContent('code')));
    $heading = \Illuminate\Support\Facades\Lang::has("errors.$status.title") ? __("errors.$status.title") : __('errors.500.title');
    $text = \Illuminate\Support\Facades\Lang::has("errors.$status.description") ? __("errors.$status.description", ['wait' => app(\App\Services\Errors\RetryWait::class)->describe(config()->integer('store.retry_after_seconds')), 'reference' => '']) : '';
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $heading }}</title>
</head>
<body>
    <main>
        <p>{{ __('errors.label', ['code' => $status]) }}</p>
        <h1>{{ $heading }}</h1>
        @if ($text !== '')
            <p>{{ $text }}</p>
        @endif
    </main>
</body>
</html>
