@props(['thresholdMinor', 'currentMinor', 'currency', 'condition' => null])

@php
    $progress = app(\App\Services\Store\FreeShippingMessage::class)->for((int) $thresholdMinor, (int) $currentMinor, $currency);
@endphp

{{-- How far the basket is from free shipping, drawn as a dimension line in the drawing language of the site (model-rail): notched ends,
     the scale from zero to the threshold under it, a tick where the basket stands. The amount still missing is the one strong word.
     The bar is an SVG, so no inline style; the sentence changes politely. Without a threshold nothing is drawn. --}}
@if ($progress !== null)
    <div {{ $attributes->class('flex min-w-0 flex-col gap-action') }} data-free-shipping data-state="{{ $progress['achieved'] ? 'achieved' : 'progress' }}">
        <p @class(['type-body flex min-w-0 items-start gap-2', 'text-success' => $progress['achieved']]) aria-live="polite">
            <x-store.icon :name="$progress['achieved'] ? 'check-circle' : 'truck'" size="size-5 shrink-0" />
            <span class="min-w-0 break-words">
                @if ($progress['achieved'])
                    <strong class="font-semibold">{{ $progress['message'] }}</strong>
                @else
                    {!! __('commerce.shipping.remaining', ['amount' => '<strong class="font-semibold text-text-strong tabular-nums">'.e($progress['remaining']).'</strong>']) !!}
                @endif
            </span>
        </p>
        <div class="flex min-w-0 flex-col gap-1.5" data-free-shipping-scale>
            <div @class(['flex h-3 items-center border-x', 'border-success' => $progress['achieved'], 'border-text-strong/50' => ! $progress['achieved']])>
                <svg role="progressbar" aria-label="{{ __('commerce.shipping.label') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['percent'] }}" aria-valuetext="{{ $progress['message'] }}" viewBox="0 0 100 4" preserveAspectRatio="none" class="h-1.5 w-full">
                    <rect width="100" height="4" class="fill-border-subtle" />
                    <rect width="{{ $progress['percent'] }}" height="4" @class(['fill-success' => $progress['achieved'], 'fill-action-primary' => ! $progress['achieved']]) />
                </svg>
            </div>
            <p aria-hidden="true" class="type-caption flex min-w-0 items-baseline justify-between gap-2 tabular-nums text-text-muted">
                <span>{{ $progress['start'] }}</span>
                <span @class(['font-semibold', 'text-success' => $progress['achieved'], 'text-text-strong' => ! $progress['achieved']])>{{ $progress['threshold'] }}</span>
            </p>
        </div>
        @if (filled($condition))
            <p class="type-caption break-words text-text-muted" data-free-shipping-condition>{{ $condition }}</p>
        @endif
    </div>
@endif
