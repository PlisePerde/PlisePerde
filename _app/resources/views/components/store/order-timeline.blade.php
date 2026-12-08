@props(['steps', 'carrier' => null, 'trackingNumber' => null, 'trackingUrl' => null])

@php
    $clock = app(\App\Services\Localization\ShopClock::class);
    $states = [
        'complete' => ['icon' => 'check', 'box' => 'border-text-strong bg-selected-strong-bg text-selected-strong-fg', 'text' => 'text-text-strong'],
        'current' => ['icon' => 'ellipsis-horizontal', 'box' => 'border-action-primary bg-surface text-action-primary', 'text' => 'text-text-strong'],
        'upcoming' => ['icon' => null, 'box' => 'border-border-subtle bg-surface text-text-muted', 'text' => 'text-text-muted'],
        'failed' => ['icon' => 'x-mark', 'box' => 'border-danger bg-surface text-danger', 'text' => 'text-danger'],
    ];
    // A state the timeline does not know is read as not reached yet, never as a raw key.
    $steps = array_map(static fn (array $step): array => [...$step, 'state' => array_key_exists($step['state'] ?? '', $states) ? $step['state'] : 'upcoming'], $steps);
@endphp

{{-- The path of one order, step by step (a plain list, so it reads in order without CSS): every step says its state in words, not only in colour. --}}
@if ($steps !== [])
    <div {{ $attributes->class('flex min-w-0 flex-col gap-stack') }} data-order-timeline>
        <ol class="flex flex-col" aria-label="{{ __('commerce.timeline.label') }}">
            @foreach ($steps as $step)
                @php $state = $states[$step['state']]; @endphp
                <li class="flex gap-3 pb-stack last:pb-0" data-step-state="{{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                    <span class="flex shrink-0 flex-col items-center">
                        <span class="inline-flex size-7 items-center justify-center border {{ $state['box'] }}">
                            @if ($state['icon'] !== null)
                                <x-store.icon :name="$state['icon']" size="size-4" />
                            @endif
                        </span>
                    </span>
                    <div class="flex min-w-0 flex-1 flex-col gap-title-desc-tight {{ $state['text'] }}">
                        <p class="type-item-title break-words">{{ $step['label'] }}<span class="sr-only">: {{ __('commerce.timeline.state_'.$step['state']) }}</span></p>
                        @if (($step['at'] ?? null) !== null)
                            <p class="type-data"><time datetime="{{ \Carbon\CarbonImmutable::parse($step['at'])->toIso8601String() }}">{{ $clock->longDateTime($step['at']) }}</time></p>
                        @endif
                        @if (($step['note'] ?? null) !== null)
                            <p class="type-body break-words">{{ $step['note'] }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
        @if ($carrier !== null || $trackingNumber !== null || $trackingUrl !== null)
            <div class="type-body flex flex-wrap items-center gap-x-4 gap-y-title-desc border-t border-border pt-action" data-order-tracking>
                @if ($carrier !== null)
                    <p class="min-w-0 break-words">{{ __('commerce.timeline.carrier', ['carrier' => $carrier]) }}</p>
                @endif
                @if ($trackingNumber !== null)
                    <p class="min-w-0"><bdi dir="ltr" class="type-data wrap-anywhere">{{ __('commerce.timeline.number', ['number' => $trackingNumber]) }}</bdi></p>
                @endif
                @if ($trackingUrl !== null)
                    <x-store.button variant="secondary" size="sm" :href="$trackingUrl">{{ __('commerce.timeline.track') }}</x-store.button>
                @endif
            </div>
        @endif
    </div>
@else
    <p {{ $attributes->class('type-caption') }} data-order-timeline-empty>{{ __('commerce.timeline.empty') }}</p>
@endif
