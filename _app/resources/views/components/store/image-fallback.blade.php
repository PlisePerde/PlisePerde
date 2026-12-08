@props(['alt', 'ratio' => 'aspect-4/3', 'retry' => true, 'icon' => 'photo', 'broken' => false, 'compact' => false])

{{-- A picture with a placeholder (design-system.md §8): when the image cannot be loaded the placeholder takes its place with an icon and the alternative text, and a button loads it again. compact is for a thumbnail: only the icon is drawn, the text stays for assistive technology. Without JavaScript the browser's own broken-image handling remains. --}}
<div x-data="storeImageFallback(@js($broken))" x-on:error.capture="failed" {{ $attributes->class('relative min-w-0') }} data-image-fallback>
    <div @if ($broken) hidden @endif x-bind:hidden="broken">{{ $slot }}</div>
    <div @if (! $broken) hidden @endif x-bind:hidden="working" @class(['flex w-full flex-col items-center justify-center gap-title-desc border border-border bg-surface-muted text-center text-text-muted', 'p-1' => $compact, 'p-card' => ! $compact, $ratio]) data-image-placeholder>
        <x-store.icon :name="$icon" :size="$compact ? 'md' : 'xl'" />
        <span @class(['type-body break-words', 'sr-only' => $compact])>{{ __('states.image.unavailable') }}</span>
        <span @class(['type-caption max-w-full break-words', 'sr-only' => $compact])>{{ $alt }}</span>
        @if ($retry && ! $compact)
            <x-store.button variant="secondary" size="sm" x-on:click="retry" data-image-retry>{{ __('states.image.reload') }}</x-store.button>
        @endif
    </div>
</div>
