@props(['name', 'label', 'min' => 0, 'max' => 100, 'step' => 1, 'value' => null, 'unit' => null, 'hint' => null, 'error' => null, 'disabled' => false, 'ticks' => false])

@php
    $value ??= $min;
    $tickValues = $ticks === true ? [$min, $max] : array_values((array) ($ticks ?: []));
    $span = (float) $max - (float) $min;
    // A mark sits where its value is on the track, not at an even distance from its neighbours.
    $marks = array_map(static function (mixed $tick) use ($min, $span): array {
        $at = $span > 0 ? round(max(0, min(100, ((float) $tick - (float) $min) / $span * 100)), 2) : 0.0;

        return ['value' => $tick, 'at' => $at, 'anchor' => $at <= 5 ? 'start' : ($at >= 95 ? 'end' : 'middle')];
    }, $tickValues);
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
    $text = $unit !== null ? $value.' '.$unit : (string) $value;
@endphp

{{-- A single value on a line. The thumb is a native range input, so the keyboard (arrows, Home, End, Page keys) and wire:model work as they do everywhere. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" {{ $attributes->only('class') }}>
    <div class="flex min-w-0 flex-col gap-title-desc-tight" x-data="storeSlider(@js($value), @js($unit))">
        <output for="{{ $name }}" class="type-data self-end text-text-strong" x-text="text">{{ $text }}</output>
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="range"
            min="{{ $min }}"
            max="{{ $max }}"
            step="{{ $step }}"
            value="{{ $value }}"
            aria-valuetext="{{ $text }}"
            x-bind:aria-valuetext="text"
            x-on:input="update"
            @disabled($disabled)
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($error !== null) aria-invalid="true" @endif
            {{ $attributes->except('class')->class('store-range') }}
        >
        @if ($marks !== [])
            <div class="px-3" aria-hidden="true">
                <svg class="type-data h-5 w-full overflow-visible" data-slider-ticks>
                    @foreach ($marks as $mark)
                        <text x="{{ $mark['at'] }}%" y="70%" text-anchor="{{ $mark['anchor'] }}" fill="currentColor">{{ $mark['value'] }}</text>
                    @endforeach
                </svg>
            </div>
        @endif
    </div>
</x-store.field>
