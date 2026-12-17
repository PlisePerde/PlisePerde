@props(['code'])

@php($file = 'images/flags/'.app(\App\Services\Localization\TurkishText::class)->lower($code, 'en').'.svg')

{{-- A country's flag (spec 099). The five drawn by the stylesheet come from x-store.flag; every other country is a small file of its own, fetched only when a list holding it is opened. Decorative: the country is named beside it. --}}
@if (is_file(public_path($file)))
<img src="{{ asset($file) }}" alt="" width="21" height="14" loading="lazy" decoding="async" {{ $attributes->class('flag') }}>
@else
<x-store.flag :tag="$code.'-'.$code" {{ $attributes }} />
@endif
