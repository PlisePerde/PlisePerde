@props(['thresholdMinor', 'currentMinor', 'currency'])

@php
    $progress = app(\App\Services\Store\FreeShippingMessage::class)->for((int) $thresholdMinor, (int) $currentMinor, $currency);
@endphp

{{-- How far the basket is from free shipping: a drawn bar (no inline style) and one sentence that changes politely. Without a threshold nothing is drawn. --}}
@if ($progress !== null)
    <div {{ $attributes->class('flex min-w-0 flex-col gap-title-desc') }} data-free-shipping data-state="{{ $progress['achieved'] ? 'achieved' : 'progress' }}">
        <p @class(['type-body flex items-start gap-2', 'text-success' => $progress['achieved']]) aria-live="polite">
            <x-store.icon :name="$progress['achieved'] ? 'check-circle' : 'truck'" size="size-4 mt-0.5 shrink-0" />
            <span class="min-w-0 break-words">{{ $progress['message'] }}</span>
        </p>
        <svg role="progressbar" aria-label="{{ __('commerce.shipping.label') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['percent'] }}" viewBox="0 0 100 4" preserveAspectRatio="none" class="h-1.5 w-full border border-border-subtle">
            <rect width="100" height="4" class="fill-surface-sunken" />
            <rect width="{{ $progress['percent'] }}" height="4" @class(['fill-success' => $progress['achieved'], 'fill-action-primary' => ! $progress['achieved']]) />
        </svg>
    </div>
@endif
