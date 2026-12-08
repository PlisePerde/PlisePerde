@props(['title', 'startsAt', 'endsAt' => null, 'place' => null, 'summary' => null, 'registerHref' => null, 'status' => 'open', 'level' => 3])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
    $dates = app(\App\Services\Store\Corporate\CorporateDates::class);
    $start = $dates->parts($startsAt);
    $end = $endsAt === null ? null : $dates->parts($endsAt);
    $statuses = ['full' => 'corporate.event.full', 'cancelled' => 'corporate.event.cancelled', 'past' => 'corporate.event.past'];
    $open = $status === 'open' && $registerHref !== null;
@endphp

{{-- An event: a date block (day and month, the full date is in the datetime), the title, the time and place, and the way to register. Full, cancelled and past events say so and offer no registration. --}}
<article {{ $attributes->class('flex min-w-0 flex-wrap gap-stack border border-border bg-surface p-card') }} data-event-card data-status="{{ $status }}">
    <time datetime="{{ $start['iso'] }}" class="flex min-h-16 min-w-16 shrink-0 flex-col items-center justify-center self-start border border-border-strong p-1 text-center">
        <span class="type-price-lg" aria-hidden="true">{{ $start['day'] }}</span>
        <span class="type-eyebrow" aria-hidden="true">{{ $start['month'] }}</span>
        <span class="sr-only">{{ $start['long'] }}</span>
    </time>
    <div class="flex min-w-0 flex-1 basis-48 flex-col gap-title-desc-tight">
        <div class="flex flex-wrap items-center gap-2">
            <{{ $tag }} class="type-card-title min-w-0 break-words">{{ $title }}</{{ $tag }}>
            @if (isset($statuses[$status]))
                <x-store.badge variant="made-to-measure">{{ __($statuses[$status]) }}</x-store.badge>
            @endif
        </div>
        <p class="type-caption">{{ $start['long'] }}, {{ $start['time'] }}@if ($end !== null) – {{ $end['time'] }}@endif</p>
        @if ($place !== null)
            <p class="type-caption flex min-w-0 items-center gap-1.5"><x-store.icon name="map-pin" size="sm" /><span class="min-w-0 break-words">{{ $place }}</span></p>
        @endif
        @if ($summary !== null)
            <p class="type-description">{{ $summary }}</p>
        @endif
        @if ($open)
            <div><x-store.button :href="$registerHref" variant="secondary" size="sm">{{ __('corporate.event.register') }}<span class="sr-only">: {{ $title }}</span></x-store.button></div>
        @endif
    </div>
</article>
