@props(['name' => 'address_search', 'label' => null, 'suggestions' => [], 'values' => [], 'fieldErrors' => [], 'prefix' => '', 'hint' => null, 'disabled' => false, 'remote' => false, 'fields' => true])

@php
    $fieldLabels = ['province' => __('controls.address_province'), 'district' => __('controls.address_district'), 'street' => __('controls.address_street'), 'postal_code' => __('controls.address_postal')];
    $config = [
        'id' => $name,
        'options' => array_values($suggestions),
        'selected' => '',
        'text' => null,
        'remote' => $remote,
        'loading' => false,
        'locale' => app()->getLocale(),
        'messages' => ['empty' => __('controls.no_results'), 'loading' => __('controls.loading_results'), 'count' => __('controls.results_count', ['count' => ':count'])],
    ];
@endphp

{{-- Address suggestions without an outside service. With `fields` the options carry the province, district, street and postal code and choosing one fills those four fields, which stay editable. A page with its own fields passes :fields="false" and listens for `store-address-chosen`; with `remote` it answers `store-combobox-query` with `store-combobox-options`. --}}
<div {{ $attributes->class('flex flex-col gap-4') }} x-data="storeAddressAutocomplete(@js($config))">
    <x-store.combobox bare :name="$name" :label="$label ?? __('controls.address_search')" :options="$suggestions" :hint="$hint ?? __('controls.address_hint')" :remote="$remote" :disabled="$disabled" />
    @if ($fields)
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($fieldLabels as $key => $fieldLabel)
                <x-store.field :name="$prefix.$key" :label="$fieldLabel" :error="$fieldErrors[$key] ?? null">
                    <x-store.input :name="$prefix.$key" :value="$values[$key] ?? null" :error="$fieldErrors[$key] ?? null" :disabled="$disabled" x-ref="{{ $key }}" autocomplete="{{ $key === 'postal_code' ? 'postal-code' : ($key === 'street' ? 'address-line1' : 'address-level'.($key === 'province' ? '1' : '2')) }}" />
                </x-store.field>
            @endforeach
        </div>
    @endif
</div>
