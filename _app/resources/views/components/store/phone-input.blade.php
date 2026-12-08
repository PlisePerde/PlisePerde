@props(['name' => 'phone', 'countries', 'country', 'error' => null, 'hint' => null, 'model' => 'phone', 'countryName' => 'phoneCountry'])

{{-- A phone number with its country code. model and countryName name the Livewire properties, so a page can hold two of them. --}}
<div {{ $attributes->class('grid min-w-0 gap-2 sm:grid-cols-[minmax(0,14rem)_minmax(0,1fr)]') }} data-phone-input>
    <label for="{{ $countryName }}" class="sr-only">{{ __('customer.profile.phone_country') }}</label>
    <x-store.select :name="$countryName" wire:model.live="{{ $countryName }}" autocomplete="tel-country-code" :options="$countries" :selected="$country" />
    <x-store.input :name="$name" type="tel" wire:model="{{ $model }}" autocomplete="tel-national" :hint="$hint" :error="$error" />
</div>
