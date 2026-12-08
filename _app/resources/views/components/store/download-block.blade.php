@props(['block'])

<div class="flex min-w-0 flex-wrap items-center justify-between gap-stack border border-border p-card" data-download-block>
    <div class="flex min-w-0 flex-col gap-title-desc-tight">
        <p class="type-card-title break-words">{{ $block['title'] }}</p>
        @isset($block['description'])
            <p class="type-description break-words">{{ $block['description'] }}</p>
        @endisset
    </div>
    <x-store.button variant="secondary" :href="\App\Services\Routing\SiteUrl::ownPath(\Illuminate\Support\Facades\Storage::disk('public')->url($block['file']))" download :file-type="''"><x-store.icon name="arrow-down-tray" size="sm" />{{ __('store.download_pdf') }}<span class="sr-only">: {{ $block['title'] }}</span></x-store.button>
</div>
