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
    // The drawing file repeats aria-hidden and carries two attributes inline SVG does not need, and the round line ends of every path are set once in app-feel.css; a page prints about a hundred icons.
    $drawing = new \Illuminate\Support\HtmlString(str_replace([' xmlns="http://www.w3.org/2000/svg"', ' aria-hidden="true" data-slot="icon"', ' stroke-linecap="round" stroke-linejoin="round"'], '', svg('heroicon-o-'.$name, $attributes->get('class'), $attributes->except('class')->getAttributes())->toHtml()));
@endphp

{{ $drawing }}
