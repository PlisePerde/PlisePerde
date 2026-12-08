@props(['minDays' => null, 'maxDays' => null, 'productionDays' => 0, 'delayDays' => 0, 'from' => null, 'earliest' => null, 'latest' => null, 'dateText' => null, 'live' => true])

@php
    $clock = app(\App\Services\Localization\ShopClock::class);
    // A caller that already knows the dates passes earliest and latest; otherwise the service counts them on the shop's holiday
    // calendar: the production days (and any delay) first, then the carrier's window.
    $ready = $earliest !== null;
    $known = $ready || ($minDays !== null && $maxDays !== null);
    $delayed = $known && $delayDays > 0;
    $state = ! $known ? 'unknown' : ($delayed ? 'delayed' : 'estimated');
    if ($ready) {
        $earliest = \Carbon\CarbonImmutable::parse($earliest);
        $latest = $latest === null ? $earliest : \Carbon\CarbonImmutable::parse($latest);
    } elseif ($known) {
        ['earliest' => $earliest, 'latest' => $latest] = app(\App\Services\Production\ProductionOutlook::class)->arrivalWindow($from === null ? $clock->now() : \Carbon\CarbonImmutable::parse($from), max(0, (int) $productionDays) + max(0, (int) $delayDays), (int) $minDays, (int) $maxDays);
    }
    $window = $known ? ['from' => $clock->longDate($earliest), 'to' => $clock->longDate($latest)] : [];
    $icon = match ($state) {
        'delayed' => 'exclamation-triangle',
        'unknown' => 'question-mark-circle',
        default => 'truck',
    };
    $message = match ($state) {
        'unknown' => __('commerce.delivery.unknown'),
        'delayed' => __('commerce.delivery.delayed', ['days' => (int) $delayDays] + $window),
        default => match (true) {
            // A page that already words the window like its other delivery surfaces hands the words in (MSF-26).
            $dateText !== null => __('commerce.delivery.estimated_single', ['date' => $dateText]),
            $earliest->isSameDay($latest) => __('commerce.delivery.estimated_single', ['date' => $window['from']]),
            default => __('commerce.delivery.estimated', $window),
        },
    };
@endphp

{{-- When the order is expected: the production time and the carrier's window turned into dates; a delay or an unknown date is said in words and in a different icon. --}}
<div {{ $attributes->class(['type-body flex min-w-0 flex-col gap-title-desc-tight border p-card-compact', 'border-border-subtle text-text-strong' => $state !== 'delayed', 'border-warning text-warning' => $state === 'delayed']) }} data-delivery-estimate="{{ $state }}">
    <p class="flex items-start gap-2" @if ($live) aria-live="polite" @endif>
        <x-store.icon :name="$icon" size="sm" class="mt-0.5" />
        <span class="min-w-0 break-words">{{ $message }}</span>
    </p>
    @if ($known && $productionDays > 0)
        <p class="type-caption ps-6">{{ __('commerce.delivery.production', ['days' => (int) $productionDays]) }}</p>
    @endif
</div>
