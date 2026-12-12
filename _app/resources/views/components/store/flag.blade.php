@props(['tag', 'onlyDrawn' => false])

@php
    $text = app(\App\Services\Localization\TurkishText::class);
    $parts = explode('-', $tag);
    $region = count($parts) > 1 ? $text->upper((string) end($parts), 'en') : '';
    // A language added later without a drawing of its own still gets a tile: its code, so it is never mistaken for another country.
    $drawn = in_array($region, ['TR', 'US', 'DE', 'FR', 'NL'], true);
@endphp

{{-- The shop's own flag drawings (spec 065), painted by the stylesheet so a page that lists the languages repeatedly stays small. Decorative: the language is always named in words beside it. --}}
@if ($drawn || ! $onlyDrawn)
<span aria-hidden="true" data-flag="{{ $drawn ? $region : 'code' }}" {{ $attributes->class('flag') }}>@if (! $drawn){{ $text->upper($parts[0], 'en') }}@endif</span>
@endif
