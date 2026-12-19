@props(['name', 'size' => 'md', 'label' => null])

@php
    // xs 12, sm 16, md 20, lg 24, xl 32px (--icon-size-*). A class string is still taken as it is, until the next major version.
    $sizes = ['xs' => 'icon-xs', 'sm' => 'icon-sm', 'md' => 'icon-md', 'lg' => 'icon-lg', 'xl' => 'icon-xl'];
    $attributes = $attributes->class([$sizes[$size] ?? $size, 'shrink-0']);
    $attributes = $label === null
        ? $attributes->merge(['aria-hidden' => 'true'])
        : $attributes->merge(['role' => 'img', 'aria-label' => $label]);
@endphp

@php
    $drawing = new \Illuminate\Support\HtmlString(app(\App\Services\Store\IconDrawing::class)->outline($name, (string) $attributes->get('class'), $attributes->except('class')->getAttributes()));
@endphp

{{ $drawing }}
