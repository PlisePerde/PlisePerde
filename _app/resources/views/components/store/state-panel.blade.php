@props(['variant' => 'empty', 'size' => 'section', 'title' => null, 'message' => null, 'icon' => null, 'tone' => null, 'level' => 2, 'retry' => false, 'retryAction' => null, 'retrying' => false, 'retryLabel' => null, 'quiet' => false, 'compact' => false])

@php
    $variants = [
        'empty' => ['icon' => 'inbox', 'tone' => 'neutral', 'role' => 'status'],
        'no-results' => ['icon' => 'magnifying-glass', 'tone' => 'neutral', 'role' => 'status'],
        'error' => ['icon' => 'exclamation-circle', 'tone' => 'danger', 'role' => 'alert'],
        'offline' => ['icon' => 'signal-slash', 'tone' => 'warning', 'role' => 'status'],
        'maintenance' => ['icon' => 'wrench-screwdriver', 'tone' => 'info', 'role' => 'status'],
        'forbidden' => ['icon' => 'lock-closed', 'tone' => 'danger', 'role' => null],
        'session-expired' => ['icon' => 'clock', 'tone' => 'warning', 'role' => 'alert'],
        'not-found' => ['icon' => 'question-mark-circle', 'tone' => 'neutral', 'role' => null],
        'partial-failure' => ['icon' => 'exclamation-triangle', 'tone' => 'warning', 'role' => 'alert'],
        'rate-limited' => ['icon' => 'hand-raised', 'tone' => 'warning', 'role' => 'alert'],
    ];
    $tones = [
        'neutral' => 'text-text-muted',
        'danger' => 'text-danger',
        'warning' => 'text-warning',
        'info' => 'text-info',
    ];
    $sizes = [
        'inline' => 'flex-row items-start gap-action border border-border p-card text-start',
        'section' => 'blueprint flex-col items-center gap-action border border-border px-card py-10 text-center',
        'page' => 'flex-col items-center gap-stack px-card text-center '.($compact ? 'py-6' : 'py-section'),
    ];
    $chosen = $variants[$variant] ?? $variants['empty'];
    $size = array_key_exists($size, $sizes) ? $size : 'section';
    $key = str_replace('-', '_', array_key_exists($variant, $variants) ? $variant : 'empty');
    $title ??= __('states.variants.'.$key.'.title');
    $message ??= __('states.variants.'.$key.'.message');
    // icon="false" draws none; quiet panels are plain page content and are not announced.
    $iconName = $icon === false ? null : ($icon ?? $chosen['icon']);
    $role = $quiet ? null : $chosen['role'];
    $titleRole = ['inline' => 'type-card-title', 'section' => 'type-section-title', 'page' => 'type-page-title'][$size];
    $toneClass = $tones[$tone ?? $chosen['tone']] ?? $tones['neutral'];
    $headingTag = 'h'.min(6, max(1, (int) $level));
    $retryText = $retrying ? __('states.retrying') : ($retryLabel ?? __('states.retry'));
    $hasActions = $retry || isset($primary) || isset($secondary);
@endphp

{{-- One status panel for a region or a whole page (design-system.md §8.5): an icon, a title, a message and up to two actions. A failure that appears after the page loaded is announced at once; a lasting state such as not found is plain page content. --}}
<section @if ($role !== null) role="{{ $role }}" @endif @if ($retrying) aria-busy="true" @endif {{ $attributes->class(['flex', $sizes[$size]]) }} data-state-panel="{{ array_key_exists($variant, $variants) ? $variant : 'empty' }}" data-size="{{ $size }}">
    @if ($iconName !== null)
        <x-store.icon :name="$iconName" :size="$size === 'inline' ? 'md' : 'xl'" :class="$size === 'inline' ? 'mt-0.5 '.$toneClass : $toneClass" />
    @endif
    <div @class(['flex min-w-0 max-w-full flex-1 flex-col gap-title-desc', 'items-center' => $size !== 'inline'])>
        <{{ $headingTag }} class="{{ $titleRole }} max-w-full wrap-anywhere">{{ $title }}</{{ $headingTag }}>
        @if (filled($message))
            <p class="type-description max-w-md wrap-anywhere">{{ $message }}</p>
        @endif
        @if (! $slot->isEmpty())
            <div class="type-body min-w-0 max-w-full wrap-anywhere sm:max-w-md">{{ $slot }}</div>
        @endif
        @if ($hasActions)
            <div @class(['flex max-w-full flex-wrap gap-action pt-title-desc', 'justify-center' => $size !== 'inline'])>
                @if ($retry)
                    <x-store.button :variant="isset($primary) ? 'secondary' : 'primary'" :aria-disabled="$retrying ? 'true' : null" :aria-busy="$retrying ? 'true' : null" :wire:click="$retrying ? null : $retryAction" data-retry>
                        @if ($retrying)
                            <x-store.spinner />
                        @else
                            <x-store.icon name="arrow-path" size="sm" />
                        @endif
                        <span>{{ $retryText }}</span>
                    </x-store.button>
                @endif
                @isset($primary)
                    {{ $primary }}
                @endisset
                @isset($secondary)
                    {{ $secondary }}
                @endisset
            </div>
        @endif
    </div>
</section>
