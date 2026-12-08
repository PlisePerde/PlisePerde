@props(['id' => 'region-country'])

@php
    $choices = app(\App\Services\Regions\RegionChoices::class);
    $options = $choices->options();
    $current = $choices->current();
@endphp

@if ($options !== [])
    <form method="post" action="{{ route('region.select') }}" {{ $attributes->class('flex min-w-0 flex-wrap items-center gap-2') }} data-region-selector data-region-form>
        @csrf
        <input type="hidden" name="return" value="{{ app(\App\Services\Store\Language\LanguageTargets::class)->for(request())[app()->getLocale()] }}">
        <label for="{{ $id }}" class="type-eyebrow">{{ __('product_extras.region.label') }}</label>
        <x-store.select name="country" :id="$id" :options="$options" :selected="$current" class="w-auto min-w-24 max-w-full" x-data x-on:change="$el.form.requestSubmit()" />
        <noscript><x-store.button type="submit" variant="secondary">{{ __('product_extras.region.apply') }}</x-store.button></noscript>
    </form>
@endif
