@props(['id', 'label', 'value' => null, 'max' => 100, 'size' => 'default', 'state' => 'default', 'helper' => null])

@php
    $determinate = $value !== null;
    $percent = $determinate && $max > 0 ? (int) round(min($value, $max) / $max * 100) : null;
    $outcome = in_array($state, ['success', 'error'], true) ? __('overlays.progress.state.'.$state) : null;
    $icons = ['success' => 'check-circle', 'error' => 'exclamation-circle'];
    $tones = ['success' => 'text-success', 'error' => 'text-danger'];
@endphp

{{-- The one progress bar (design-system.md §8): the native progress element, so the role and the value are the browser's own; without a value it is indeterminate. A finished or failed bar says so in words and in an icon, not in colour alone. --}}
<div {{ $attributes->class('flex flex-col gap-2') }} data-progress-bar="{{ $state }}">
    <div class="type-body flex min-w-0 flex-wrap items-baseline justify-between gap-x-stack gap-y-title-desc-tight">
        <label for="{{ $id }}" class="type-label min-w-0 break-words">{{ $label }}</label>
        <span class="flex min-w-0 flex-wrap items-center gap-1 break-words {{ $tones[$state] ?? 'text-text-body' }}">
            @if ($outcome !== null)
                <x-store.icon :name="$icons[$state]" size="sm" />
                <span>{{ $outcome }}</span>
            @elseif ($percent !== null)
                <span class="type-data">{{ __('overlays.progress.percent', ['value' => $percent]) }}</span>
            @endif
        </span>
    </div>
    <progress id="{{ $id }}" class="progress-bar" data-size="{{ $size }}" data-state="{{ $state }}" max="{{ $max }}" @if ($determinate) value="{{ min($value, $max) }}" @endif @if ($helper !== null) aria-describedby="{{ $id }}-helper" @endif>@if ($percent !== null){{ $percent }}%@endif</progress>
    @if ($helper !== null)
        <p id="{{ $id }}-helper" class="type-caption break-words">{{ $helper }}</p>
    @endif
</div>
