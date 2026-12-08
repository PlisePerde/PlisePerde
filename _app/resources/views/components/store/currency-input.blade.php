@props(['name', 'label', 'minor' => null, 'currency' => null, 'min' => null, 'max' => null, 'placeholder' => null, 'hint' => null, 'error' => null, 'required' => false, 'optional' => false, 'disabled' => false, 'readonly' => false])

@php
    $fields = app(\App\Services\Store\Fields\CurrencyFieldFormat::class);
    $format = $fields->for($currency, app()->getLocale());
    $hint ??= $min !== null && $max !== null ? __('fields.currency.range_hint', ['min' => $fields->text($min, $format['code']), 'max' => $fields->text($max, $format['code'])]) : null;
    $describedBy = trim($name.'-unit '.($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
    $config = [
        'minor' => $minor,
        'min' => $min,
        'max' => $max,
        'exponent' => $format['exponent'],
        'decimal' => $format['decimal'],
        'group' => $format['group'],
        'messages' => ['adjusted' => __('fields.currency.adjusted', ['amount' => ':amount'])],
    ];
@endphp

{{-- An amount field (design-system.md §8.4): the person types localized decimals, the form receives integer minor units (kuruş, cents) in a hidden input, so no float is ever written. The currency comes from the prop or the shop's base currency. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" :required="$required" :optional="$optional" {{ $attributes->only('class') }}>
    <div class="flex flex-col gap-1" x-data="storeCurrencyInput(@js($config))" data-currency="{{ $format['code'] }}">
        <div @class(['input-group tap flex items-stretch border bg-surface', 'border-border-strong' => $error === null, 'border-danger' => $error !== null]) @if ($error !== null) data-invalid="true" @endif>
            <input
                id="{{ $name }}"
                type="text"
                inputmode="{{ $format['exponent'] > 0 ? 'decimal' : 'numeric' }}"
                autocomplete="off"
                x-ref="input"
                x-on:input="typed"
                x-on:blur="settle"
                @if ($minor !== null) value="{{ $fields->plain($minor, $format) }}" @endif
                @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
                aria-describedby="{{ $describedBy }}"
                @if ($error !== null) aria-invalid="true" @endif
                @required($required)
                @disabled($disabled)
                @readonly($readonly)
                class="min-h-11 min-w-0 flex-1 border-0 type-field bg-transparent px-3 text-end tabular-nums text-text-strong placeholder:text-text-subtle focus-visible:outline-none disabled:cursor-not-allowed disabled:text-text-muted"
            >
            <span id="{{ $name }}-unit" class="flex items-center border-s border-border bg-surface-muted px-3 text-sm text-text-muted">{{ $format['unit'] }}</span>
        </div>
        <input type="hidden" id="{{ $name }}-minor" name="{{ $name }}" value="{{ $minor }}" x-ref="value" @disabled($disabled) {{ $attributes->except('class') }}>
        <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
    </div>
</x-store.field>
