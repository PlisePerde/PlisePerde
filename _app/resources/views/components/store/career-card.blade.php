@props(['title', 'department' => null, 'location' => null, 'type' => null, 'postedAt' => null, 'summary' => null, 'href' => null, 'closed' => false, 'level' => 3])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
    $posted = $postedAt === null ? null : app(\App\Services\Store\Corporate\CorporateDates::class)->parts($postedAt);
    $facts = [
        ['icon' => 'building-office-2', 'term' => __('corporate.careers.department'), 'value' => $department],
        ['icon' => 'map-pin', 'term' => __('corporate.careers.location'), 'value' => $location],
        ['icon' => 'clock', 'term' => __('corporate.careers.type'), 'value' => $type],
    ];
@endphp

{{-- One open position: title, the department, place and working time as a definition list, the posting date and the way to apply. A closed position says so and offers no action. --}}
<article {{ $attributes->class('flex min-w-0 flex-col gap-stack border border-border bg-surface p-card sm:flex-row sm:items-start sm:justify-between') }} data-career-card data-closed="{{ $closed ? 'true' : 'false' }}">
    <div class="flex min-w-0 flex-col gap-title-desc">
        <div class="flex min-w-0 flex-wrap items-center gap-2">
            <{{ $tag }} class="type-card-title min-w-0 break-words">{{ $title }}</{{ $tag }}>
            @if ($closed)
                <x-store.badge variant="made-to-measure">{{ __('corporate.careers.closed') }}</x-store.badge>
            @endif
        </div>
        @if ($summary !== null)
            <p class="type-description max-w-prose">{{ $summary }}</p>
        @endif
        <dl class="type-caption flex flex-wrap gap-x-5 gap-y-1">
            @foreach ($facts as $fact)
                @if ($fact['value'] !== null)
                    <div class="flex min-w-0 items-center gap-1.5"><dt class="sr-only">{{ $fact['term'] }}</dt><x-store.icon :name="$fact['icon']" size="sm" /><dd class="min-w-0 wrap-anywhere">{{ $fact['value'] }}</dd></div>
                @endif
            @endforeach
            @if ($posted !== null)
                <div class="flex min-w-0 items-center gap-1.5"><dt class="sr-only">{{ __('corporate.careers.posted') }}</dt><x-store.icon name="calendar-days" size="sm" /><dd class="min-w-0"><time datetime="{{ $posted['iso'] }}">{{ $posted['long'] }}</time></dd></div>
            @endif
        </dl>
    </div>
    @if (! $closed && $href !== null)
        <x-store.button :href="$href" variant="primary" class="shrink-0">{{ __('corporate.careers.apply') }}<span class="sr-only">: {{ $title }}</span></x-store.button>
    @endif
</article>
