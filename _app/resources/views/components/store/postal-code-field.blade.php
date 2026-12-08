@props(['name' => 'postal_code', 'label', 'country' => 'TR', 'source' => 'country', 'value' => null, 'hint' => null, 'error' => null, 'required' => false, 'optional' => false, 'disabled' => false, 'readonly' => false])

@php
    $rules = app(\App\Services\Store\Fields\PostalCodeRules::class);
    $current = $rules->for($country);
    // Without a hint of its own the example is the hint of the field; with one it stands beside it.
    $exampleId = $name.($hint === null ? '-hint' : '-example');
    $describedBy = trim($name.'-hint '.($error !== null ? $name.'-error ' : '').$name.'-client '.($hint === null ? '' : $exampleId));
    $config = [
        'country' => $country,
        'source' => $source,
        'serverError' => $error !== null,
        'rules' => $rules->all(),
        'messages' => ['invalid' => __('fields.postal.invalid', ['example' => ':example']), 'example' => __('fields.postal.example', ['example' => ':example'])],
    ];
@endphp

{{-- A postal code field (design-system.md §8.4): mask, keyboard and pattern come from config/postal-codes.php per country (Turkey: five digits). It follows a country field with the name given in source, checks the code when it is left and gives an example. It does not replace the checkout address form. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" :required="$required" :optional="$optional" {{ $attributes->only('class') }}>
    <div class="flex min-w-0 flex-col" x-data="storePostalCodeField(@js($config))" x-on:input.window="countryInput">
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="text"
            autocomplete="postal-code"
            x-ref="input"
            x-on:input="typed"
            x-on:blur="validate"
            inputmode="{{ $current['inputmode'] }}"
            maxlength="{{ strlen($current['mask']) }}"
            placeholder="{{ $current['example'] }}"
            @if ($value !== null) value="{{ $value }}" @endif
            aria-describedby="{{ $describedBy }}"
            @if ($error !== null) aria-invalid="true" @endif
            @required($required)
            @disabled($disabled)
            @readonly($readonly)
            {{ $attributes->except('class')->class('tap control') }}
        >
        <p id="{{ $exampleId }}" class="type-caption mt-label" x-text="example">{{ __('fields.postal.example', ['example' => $current['example']]) }}</p>
        <p id="{{ $name }}-client" role="alert" class="contents"><span class="type-body mt-label text-danger" x-text="message" x-show="message" x-cloak></span></p>
    </div>
</x-store.field>
