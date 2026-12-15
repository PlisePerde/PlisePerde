@props(['name' => 'phone', 'countries', 'country', 'error' => null, 'hint' => null, 'model' => 'phone', 'countryName' => 'phoneCountry', 'placeholder' => null, 'inline' => false])

@if ($inline)
    @php
        // One box: the chosen country's flag and code, then the number. The native select lies unseen over the code, so the list,
        // the keyboard and the screen reader are the browser's own.
        $dial = $country !== '' ? \libphonenumber\PhoneNumberUtil::getInstance()->getCountryCodeForRegion($country) : 0;
        $flag = app(\App\Services\Identity\PhoneCountries::class)->flag((string) $country);
        $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
    @endphp
    <div {{ $attributes->class('phone-inline') }} @if ($error !== null) data-invalid @endif data-phone-input="inline">
        <span class="phone-inline-code">
            <span aria-hidden="true">{{ $flag }}</span>
            @if ($dial > 0)
                <span aria-hidden="true" class="tabular-nums">+{{ $dial }}</span>
            @endif
            <x-store.icon name="chevron-down" size="sm" class="phone-inline-arrow" />
            <label for="{{ $countryName }}" class="sr-only">{{ __('customer.profile.phone_country') }}</label>
            <select id="{{ $countryName }}" name="{{ $countryName }}" wire:model.live="{{ $countryName }}" autocomplete="tel-country-code">
                @foreach ($countries as $value => $optionLabel)
                    <option value="{{ $value }}" @selected((string) $value === (string) $country)>{{ $optionLabel }}</option>
                @endforeach
            </select>
        </span>
        <input id="{{ $name }}" name="{{ $name }}" type="tel" wire:model="{{ $model }}" autocomplete="tel-national" inputmode="tel" @if ($placeholder !== null) placeholder="{{ $placeholder }}" @endif @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif @if ($error !== null) aria-invalid="true" @endif>
    </div>
@else
{{-- A phone number with its country code. model and countryName name the Livewire properties, so a page can hold two of them. --}}
<div {{ $attributes->class('grid min-w-0 gap-2 sm:grid-cols-[minmax(0,14rem)_minmax(0,1fr)]') }} data-phone-input>
    <label for="{{ $countryName }}" class="sr-only">{{ __('customer.profile.phone_country') }}</label>
    <x-store.select :name="$countryName" wire:model.live="{{ $countryName }}" autocomplete="tel-country-code" :options="$countries" :selected="$country" />
    <x-store.input :name="$name" type="tel" wire:model="{{ $model }}" autocomplete="tel-national" inputmode="tel" :placeholder="$placeholder" :hint="$hint" :error="$error" />
</div>
@endif
