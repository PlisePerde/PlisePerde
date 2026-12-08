<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $name }}</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/css/styleguide.css', 'resources/js/app.js'])
    @livewireStyles(['nonce' => Vite::cspNonce()])
</head>
<body class="bg-white text-text-strong">
    <main id="main" class="container-page section-space flex flex-col gap-6">
        <p class="mono-label">store.{{ $name }}</p>
        @livewire('store.'.$name, $params)
    </main>
    @livewireScripts(['nonce' => Vite::cspNonce()])
</body>
</html>
