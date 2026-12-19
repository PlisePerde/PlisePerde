@props(['code'])

@php($svg = app(\App\Services\Store\FlagArt::class)->svg($code))

{{-- A flag drawn inline (spec 108); decorative, since the country is named beside it. --}}
@if ($svg !== null)
<span aria-hidden="true" {{ $attributes->class('flag-art') }}>{!! $svg !!}</span>
@endif
