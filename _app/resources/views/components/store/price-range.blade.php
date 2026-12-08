@props(['name', 'label', 'min', 'max', 'step' => 100, 'low' => null, 'high' => null, 'currency' => null, 'hint' => null, 'error' => null, 'disabled' => false, 'modelMin' => null, 'modelMax' => null, 'legendHidden' => false])

@php
    $low ??= $min;
    $high ??= $max;
    $config = ['id' => $name, ...app(\App\Services\Store\PriceRangeConfig::class)->for($min, $max, $low, $high, $currency, app()->getLocale())];
    $unit = $config['unit'];
    $xData = 'storePriceRange('.\Illuminate\Support\Js::from($config).')';
    $units = static fn (int $minor): string => \App\Services\Localization\MinorUnits::format($minor);
@endphp

{{-- A price band for the catalogue filter: two native ranges (minor units, the form value) and two number fields (whole units) kept on the same pair of values. A released thumb or a changed field sends `store-price-range-change`; a server re-render hands the new band over in data-price-range. --}}
<x-store.fieldset :legend="$label" :name="$name" :hint="$hint" :error="$error" :disabled="$disabled" :legend-hidden="$legendHidden" gap="gap-3" {{ $attributes->only('class') }} :x-data="$xData" :data-price-range="json_encode($config)">
    <p class="type-data break-words text-text-strong" aria-live="polite"><span x-text="lowText">{{ $config['lowText'] }}</span> – <span x-text="highText">{{ $config['highText'] }}</span></p>
    <div class="store-range-dual" data-price-range-track>
        <span class="store-range-line" aria-hidden="true"></span>
        <span class="store-range-fill" aria-hidden="true"></span>
        <label for="{{ $name }}-min" class="sr-only">{{ __('controls.price_min_range') }}</label>
        <input id="{{ $name }}-min" name="{{ $name }}_min" type="range" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" value="{{ $low }}" aria-valuetext="{{ $config['lowText'] }}" x-ref="low" x-bind:value="low" x-bind:aria-valuetext="lowText" x-on:input="onLowRange" x-on:change="commit" @disabled($disabled) @if ($error !== null) aria-invalid="true" @endif @if ($modelMin !== null) wire:model.live.debounce.400ms="{{ $modelMin }}" @endif class="store-range">
        <label for="{{ $name }}-max" class="sr-only">{{ __('controls.price_max_range') }}</label>
        <input id="{{ $name }}-max" name="{{ $name }}_max" type="range" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" value="{{ $high }}" aria-valuetext="{{ $config['highText'] }}" x-ref="high" x-bind:value="high" x-bind:aria-valuetext="highText" x-on:input="onHighRange" x-on:change="commit" @disabled($disabled) @if ($error !== null) aria-invalid="true" @endif @if ($modelMax !== null) wire:model.live.debounce.400ms="{{ $modelMax }}" @endif class="store-range">
    </div>
    <div class="price-range-box">
    <div class="price-range-fields">
        @foreach ([['min', $low, 'onLowNumber', 'lowMajor', 'price_min'], ['max', $high, 'onHighNumber', 'highMajor', 'price_max']] as [$edge, $current, $handler, $bound, $labelKey])
            <div class="flex min-w-0 flex-col gap-label">
                <label for="{{ $name }}-{{ $edge }}-number" class="type-label text-text-strong">{{ __('controls.'.$labelKey) }}</label>
                <div class="flex min-w-0 items-center gap-2">
                    <input id="{{ $name }}-{{ $edge }}-number" type="number" inputmode="decimal" min="{{ $units($min) }}" max="{{ $units($max) }}" step="{{ $units($step) }}" value="{{ $units($current) }}" x-bind:value="{{ $bound }}" x-on:change="{{ $handler }}" @disabled($disabled) @if ($error !== null) aria-invalid="true" @endif @class(['tap control min-w-0', 'border-border-strong' => $error === null, 'border-danger' => $error !== null])>
                    <span class="type-body shrink-0 text-text-muted" aria-hidden="true">{{ $unit }}</span>
                </div>
            </div>
        @endforeach
    </div>
    </div>
</x-store.fieldset>
