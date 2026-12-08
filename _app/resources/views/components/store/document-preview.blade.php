@props(['name', 'url', 'id', 'type' => null, 'size' => null, 'pages' => null, 'unavailable' => false, 'previewable' => null])

@php
    $files = app(\App\Services\Store\Media\FileFacts::class);
    $kind = $type ?? $files->kind((string) parse_url($url, PHP_URL_PATH));
    $profile = $files->profile($kind);
    $canPreview = ! $unavailable && ($previewable ?? $profile['previewable']) && $files->isSameOrigin($url);
    $facts = array_values(array_filter([
        $files->label((string) parse_url($url, PHP_URL_PATH)),
        $files->size($size),
        $pages !== null ? trans_choice('media.pages', (int) $pages, ['count' => (int) $pages]) : null,
    ], static fn (?string $part): bool => $part !== null && $part !== ''));
@endphp

{{-- A document offered on the page (design-system.md §8): kind icon, name, facts, a download and, for a PDF on this site, a preview inside a dialog. The file is not requested before the visitor asks for the preview. --}}
<div {{ $attributes->class('flex min-w-0 flex-wrap items-center gap-stack border border-border p-card') }} @if ($canPreview) x-data="storeDocumentPreview(@js($url))" @endif data-document-preview="{{ $kind }}" @if ($unavailable) aria-disabled="true" @endif>
    <x-store.icon :name="$profile['icon']" size="xl" class="text-text-muted" />
    <div class="flex min-w-0 grow basis-48 flex-col gap-title-desc-tight">
        <p class="type-card-title break-words" id="{{ $id }}-name">{{ $name }}</p>
        @if ($facts !== [])
            <p class="type-data break-words" id="{{ $id }}-facts">{{ implode(' · ', $facts) }}</p>
        @endif
        @if ($unavailable)
            <x-store.helper-text tone="danger" :live="true">{{ __('media.file_unavailable') }}</x-store.helper-text>
        @elseif (! $canPreview)
            <x-store.helper-text kind="caption">{{ __('media.preview_unavailable') }}</x-store.helper-text>
        @endif
    </div>
    @unless ($unavailable)
        <div class="flex flex-wrap gap-2">
            @if ($canPreview)
                <x-store.button variant="secondary" type="button" x-on:click="open" aria-haspopup="dialog" aria-describedby="{{ $id }}-name"><x-store.icon name="eye" size="sm" />{{ __('media.preview') }}</x-store.button>
            @endif
            <x-store.button variant="primary" :href="$url" download :file-type="''" aria-describedby="{{ $id }}-name"><x-store.icon name="arrow-down-tray" size="sm" />{{ __('media.download') }}</x-store.button>
        </div>
    @endunless
    @if ($canPreview)
        <dialog x-ref="dialog" aria-label="{{ __('media.preview_dialog_label', ['name' => $name]) }}" x-on:close="closed" x-on:click.self="close" class="m-auto h-(--sheet-max-height) w-(--viewer-width) max-w-none border border-border-subtle bg-surface p-0 backdrop:bg-(color:--dialog-backdrop-strong)">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between gap-4 border-b border-border px-4 py-2">
                    <p class="type-card-title min-w-0 break-words">{{ $name }}</p>
                    <x-store.icon-button icon="x-mark" label="{{ __('store.close') }}" x-on:click="close" />
                </div>
                <iframe x-bind:src="frameSource" title="{{ __('media.preview_dialog_label', ['name' => $name]) }}" class="min-h-0 w-full flex-1 border-0"></iframe>
                <p class="type-caption border-t border-border px-card py-title-desc">{{ __('media.preview_fallback') }} <x-store.link :href="$url" download :file-type="''" class="underline underline-offset-2">{{ __('media.download') }}</x-store.link></p>
            </div>
        </dialog>
    @endif
</div>
