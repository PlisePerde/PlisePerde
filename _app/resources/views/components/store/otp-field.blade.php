@props(['name', 'label', 'length' => 6, 'value' => '', 'hint' => null, 'error' => null, 'disabled' => false, 'readonly' => false])

@php
    $digits = array_slice(array_pad(str_split(preg_replace('/\D/', '', (string) $value) ?? ''), $length, ''), 0, $length);
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
    $config = ['length' => $length, 'value' => (string) $value, 'complete' => __('fields.otp.complete')];
@endphp

{{-- A one-time code field (design-system.md §8.4): one box per digit in a labelled group, numeric keyboard, one-time-code autofill on the first box; the joined code is written to one hidden input for forms and wire:model. The boxes share a row and wrap before one gets narrower than a touch target. A resend control goes into the named slot. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" {{ $attributes->only('class') }}>
    <div class="flex min-w-0 flex-col gap-title-desc" x-data="storeOtpField(@js($config))" data-otp-field>
        <div x-ref="cells" role="group" aria-label="{{ $label }}" @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif x-on:paste="paste" class="flex max-w-xs flex-wrap gap-label">
            @foreach ($digits as $index => $digit)
                <input
                    @if ($index === 0) id="{{ $name }}" @endif
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    autocomplete="{{ $index === 0 ? 'one-time-code' : 'off' }}"
                    data-index="{{ $index }}"
                    aria-label="{{ __('fields.otp.digit', ['number' => $index + 1, 'total' => $length]) }}"
                    value="{{ $digit }}"
                    x-on:input="type"
                    x-on:keydown="key"
                    x-on:focus="select"
                    @if ($error !== null) aria-invalid="true" @endif
                    @disabled($disabled)
                    @readonly($readonly)
                    class="tap control min-w-11 flex-1 basis-0 px-0 text-center font-semibold tabular-nums"
                >
            @endforeach
        </div>
        <input type="hidden" name="{{ $name }}" value="{{ implode('', $digits) }}" x-ref="value" @disabled($disabled) {{ $attributes->except('class') }}>
        @if (isset($resend))
            <div class="type-body">{{ $resend }}</div>
        @endif
        <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
    </div>
</x-store.field>
