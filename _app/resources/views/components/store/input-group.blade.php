@props(['name', 'label', 'type' => 'text', 'value' => null, 'prefix' => null, 'suffix' => null, 'iconStart' => null, 'iconEnd' => null, 'maxlength' => null, 'counter' => false, 'mask' => null, 'clearable' => false, 'placeholder' => null, 'hint' => null, 'error' => null, 'required' => false, 'optional' => false, 'disabled' => false, 'readonly' => false])

@php
    $preset = $mask !== null ? app(\App\Services\Store\Fields\InputMasks::class)->preset($mask) : null;
    $limit = $preset !== null ? strlen($preset['pattern']) : (int) $maxlength;
    // The unit before or after the box is part of what the field asks for.
    $describedBy = trim(($prefix !== null ? $name.'-prefix ' : '').($suffix !== null ? $name.'-suffix ' : '').($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
    $config = [
        'mask' => $preset['pattern'] ?? null,
        'uppercase' => $preset['uppercase'] ?? false,
        'maxlength' => $counter ? $limit : 0,
        'messages' => ['counter' => __('fields.input.counter', ['count' => ':count', 'max' => ':max']), 'remaining' => __('fields.input.remaining', ['count' => ':count']), 'limit' => __('fields.input.limit')],
    ];
    $addon = 'type-body flex items-center bg-surface-muted px-3 text-text-muted';
@endphp

{{-- The decorations of a text field (design-system.md §8.4): a prefix and suffix text, leading and trailing icons, a mask preset (phone, iban, card-last4, date) read from a data attribute, a character counter that speaks only near the limit, and a clear button. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" :required="$required" :optional="$optional" {{ $attributes->only('class') }}>
    <div class="flex min-w-0 flex-col gap-title-desc-tight" x-data="storeInputGroup(@js($config))">
        <div @class(['input-group tap flex items-stretch border bg-surface', 'border-border-strong' => $error === null, 'border-danger' => $error !== null]) @if ($error !== null) data-invalid="true" @endif>
            @if ($iconStart !== null)
                <span class="flex items-center ps-3 text-text-muted"><x-store.icon :name="$iconStart" size="sm" /></span>
            @endif
            @if ($prefix !== null)
                <span class="{{ $addon }} border-e border-border" id="{{ $name }}-prefix">{{ $prefix }}</span>
            @endif
            <input
                id="{{ $name }}"
                name="{{ $name }}"
                type="{{ $type }}"
                x-ref="input"
                x-on:input="typed"
                @if ($value !== null) value="{{ $value }}" @endif
                @if ($preset !== null) data-mask="{{ $mask }}" inputmode="{{ $preset['inputmode'] }}" placeholder="{{ $placeholder ?? $preset['placeholder'] }}" @elseif ($placeholder !== null) placeholder="{{ $placeholder }}" @endif
                @if ($limit > 0) maxlength="{{ $limit }}" @endif
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($error !== null) aria-invalid="true" @endif
                @required($required)
                @disabled($disabled)
                @readonly($readonly)
                {{ $attributes->except('class')->class('type-field min-h-11 min-w-0 flex-1 border-0 bg-transparent px-3 text-text-strong placeholder:text-text-subtle focus-visible:outline-none disabled:cursor-not-allowed disabled:text-text-muted') }}
            >
            {{-- A read-only value cannot be cleared; no dead button greys the whole box. --}}
            @if ($clearable && ! $readonly)
                <button type="button" x-show="hasValue" x-cloak x-on:click="clear" aria-label="{{ __('fields.input.clear') }}" @disabled($disabled) class="tap inline-flex w-11 items-center justify-center text-text-muted hover:text-text-strong">
                    <x-store.icon name="x-mark" size="sm" />
                </button>
            @endif
            @if ($suffix !== null)
                <span class="{{ $addon }} border-s border-border" id="{{ $name }}-suffix">{{ $suffix }}</span>
            @endif
            @if ($iconEnd !== null)
                <span class="flex items-center pe-3 text-text-muted"><x-store.icon :name="$iconEnd" size="sm" /></span>
            @endif
        </div>
        @if ($counter && $limit > 0)
            <p class="type-caption text-end" aria-hidden="true" x-text="counterText">{{ __('fields.input.counter', ['count' => mb_strlen((string) $value), 'max' => $limit]) }}</p>
            <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
        @endif
    </div>
</x-store.field>
