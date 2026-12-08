@props(['title'])

{{-- Standalone behaviour of the installed app on iOS (mobile-pwa.md §7). --}}
<meta name="color-scheme" content="only light">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ $title }}"@if ($splash = rescue(static fn (): string => app(\App\Services\Pwa\PwaSplash::class)->addressTemplate(), null, false)) data-splash="{{ $splash }}"@endif>
