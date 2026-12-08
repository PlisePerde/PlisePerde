@props(['count' => 2, 'layout' => 'equal', 'gap' => 'md'])

@php
    $equal = [
        2 => 'grid-cols-1 md:grid-cols-2',
        3 => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
        4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
    ];
    $layouts = [
        'sidebar-left' => 'grid-cols-1 lg:grid-cols-[var(--sidebar-width)_minmax(0,1fr)]',
        'sidebar-right' => 'grid-cols-1 lg:grid-cols-[minmax(0,1fr)_var(--sidebar-width)]',
    ];
    $gaps = ['sm' => 'gap-4', 'md' => 'gap-6', 'lg' => 'gap-10'];
@endphp

{{-- A column layout: two to four equal columns that stack on a phone, or a fixed sidebar beside a flexible main column from the large breakpoint. Children are placed in source order, so a sidebar written first stacks above the main column. --}}
<div {{ $attributes->class(['grid items-start', $layouts[$layout] ?? ($equal[$count] ?? $equal[2]), $gaps[$gap] ?? $gaps['md']]) }} data-columns="{{ array_key_exists($layout, $layouts) ? $layout : $count }}">{{ $slot }}</div>
