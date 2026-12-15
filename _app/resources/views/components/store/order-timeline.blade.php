@props(['steps', 'carrier' => null, 'trackingNumber' => null, 'trackingUrl' => null, 'layout' => 'list'])

@php
    $clock = app(\App\Services\Localization\ShopClock::class);
    // A reached step steps back (light mark, plain label), the step the order is at is the strongest mark of the path (dark square,
    // bold label), a step ahead is outlined and numbered, a failed end is red. The bar colours the phone's progress segments.
    $states = [
        'complete' => ['icon' => 'check', 'box' => 'border-action-primary bg-action-primary-subtle text-action-primary-subtle-fg', 'text' => 'type-body text-text-body', 'bar' => 'bg-action-primary'],
        'current' => ['icon' => null, 'box' => 'border-surface-inverse bg-surface-inverse text-text-inverse', 'text' => 'type-card-title text-text-strong', 'bar' => 'bg-surface-inverse'],
        'upcoming' => ['icon' => null, 'box' => 'border-border bg-surface text-text-muted', 'text' => 'type-body text-text-muted', 'bar' => 'bg-border'],
        'failed' => ['icon' => 'x-mark', 'box' => 'border-danger bg-surface text-danger', 'text' => 'type-card-title text-danger', 'bar' => 'bg-danger'],
    ];
    // A state the timeline does not know is read as not reached yet, never as a raw key.
    $steps = array_values(array_map(static fn (array $step): array => [...$step, 'state' => array_key_exists($step['state'] ?? '', $states) ? $step['state'] : 'upcoming'], $steps));
    $stepper = $layout === 'stepper';
    // The step the order is at: the current one, else a failed end, else the last one reached.
    $focusIndex = array_key_last(array_filter($steps, static fn (array $step): bool => in_array($step['state'], ['current', 'failed'], true)))
        ?? array_key_last(array_filter($steps, static fn (array $step): bool => $step['state'] === 'complete'))
        ?? 0;
@endphp

{{-- The path of one order, step by step (a plain list, so it reads in order without CSS): every step says its state in words, not only in colour.
     layout="stepper" draws the path as one row joined by a rail from the medium breakpoint up; on a phone it shows the progress, the
     step the order is at and every step behind one fold that opens without JavaScript. --}}
@if ($steps !== [])
    <div {{ $attributes->class('flex min-w-0 flex-col gap-stack') }} data-order-timeline @if ($stepper) data-timeline-layout="stepper" @endif>
        @if ($stepper)
            @php $focus = $steps[$focusIndex]; @endphp
            <div class="flex min-w-0 flex-col gap-action md:hidden" data-timeline-compact>
                <span class="flex gap-1" aria-hidden="true">
                    @foreach ($steps as $step)
                        <span class="h-1 flex-1 {{ $states[$step['state']]['bar'] }}"></span>
                    @endforeach
                </span>
                <div class="flex min-w-0 items-start gap-3">
                    @include('partials.order-timeline-mark', ['state' => $states[$focus['state']], 'number' => $focusIndex + 1])
                    <div class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
                        <p class="type-eyebrow text-text-muted">{{ __('commerce.timeline.progress', ['current' => $focusIndex + 1, 'total' => count($steps)]) }}</p>
                        <p class="type-card-title break-words {{ $focus['state'] === 'failed' ? 'text-danger' : 'text-text-strong' }}">{{ $focus['label'] }}</p>
                        @if (($focus['at'] ?? null) !== null)
                            <p class="type-caption"><time datetime="{{ \Carbon\CarbonImmutable::parse($focus['at'])->toIso8601String() }}">{{ $clock->longDateTime($focus['at']) }}</time></p>
                        @endif
                    </div>
                </div>
                <details class="group/timeline min-w-0 border-t border-border">
                    <summary class="tap type-label disclosure-summary flex cursor-pointer items-center justify-between gap-action text-text-strong focus-visible:focus-ring-inset"><span class="min-w-0 break-words">{{ __('commerce.timeline.all') }}</span><x-store.icon name="chevron-down" size="sm" class="accordion-icon group-open/timeline:rotate-180" /></summary>
                    @include('partials.order-timeline-list', ['steps' => $steps, 'states' => $states, 'clock' => $clock, 'class' => 'pt-action'])
                </details>
            </div>
            <ol class="hidden min-w-0 md:grid md:auto-cols-fr md:grid-flow-col" aria-label="{{ __('commerce.timeline.label') }}">
                @foreach ($steps as $step)
                    @php
                        $state = $states[$step['state']];
                        $next = $steps[$loop->index + 1]['state'] ?? null;
                        // The rail after a step is drawn as far as the order has come.
                        $rail = match ($next) {
                            'complete', 'current' => 'bg-action-primary',
                            'failed' => 'bg-danger',
                            default => 'bg-border',
                        };
                    @endphp
                    <li class="flex min-w-0 flex-col gap-action" data-step-state="{{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                        <span class="flex min-w-0 items-center" aria-hidden="true">
                            @include('partials.order-timeline-mark', ['state' => $state, 'number' => $loop->iteration])
                            @unless ($loop->last)
                                <span class="h-0.5 min-w-2 flex-1 {{ $rail }}"></span>
                            @endunless
                        </span>
                        <div class="flex min-w-0 flex-col gap-title-desc-tight pe-3">
                            <p class="{{ $state['text'] }} break-words hyphens-auto [hyphenate-limit-chars:8_4_4]">{{ $step['label'] }}<span class="sr-only">: {{ __('commerce.timeline.state_'.$step['state']) }}</span></p>
                            @if (($step['at'] ?? null) !== null)
                                <p class="type-caption"><time datetime="{{ \Carbon\CarbonImmutable::parse($step['at'])->toIso8601String() }}">{{ $clock->displayDate($step['at']) }}</time></p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @else
            @include('partials.order-timeline-list', ['steps' => $steps, 'states' => $states, 'clock' => $clock, 'class' => null])
        @endif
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
