@props(['title', 'text' => null, 'icon' => null, 'href' => null, 'linkLabel' => null, 'level' => 3, 'layout' => 'stacked'])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
@endphp

{{-- One feature: an icon, a heading, a sentence and an optional link that covers the whole item. --}}
<div {{ $attributes->class(['flex min-w-0 gap-stack p-card', 'flex-col' => $layout === 'stacked', 'flex-wrap items-start' => $layout !== 'stacked', 'card-focus' => $href !== null]) }} data-feature-item>
    @if ($icon !== null)
        <span class="inline-flex size-10 shrink-0 items-center justify-center border border-border-strong text-text-strong"><x-store.icon :name="$icon" /></span>
    @endif
    <div @class(['flex min-w-0 flex-col gap-title-desc-tight', 'flex-1 basis-40' => $layout !== 'stacked'])>
        <{{ $tag }} class="type-card-title break-words">{{ $title }}</{{ $tag }}>
        @if ($text !== null)
            <p class="type-description">{{ $text }}</p>
        @endif
        @if ($href !== null)
            <x-store.link :href="$href" class="stretch-link tap type-label inline-flex items-center gap-1 text-action-primary hover:text-action-primary-hover">{{ $linkLabel ?? __('corporate.learn_more') }}<span class="sr-only">: {{ $title }}</span><x-store.icon name="arrow-right" size="sm" /></x-store.link>
        @endif
    </div>
</div>
