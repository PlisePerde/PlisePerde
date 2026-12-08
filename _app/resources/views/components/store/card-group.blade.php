@props(['columns' => 3, 'layout' => 'grid', 'tag' => 'div', 'gap' => 'md'])

@php
    $grids = [
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 sm:grid-cols-2',
        3 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
        4 => 'grid-cols-2 lg:grid-cols-4',
    ];
    $gaps = ['sm' => 'gap-2', 'md' => 'gap-4', 'lg' => 'gap-6'];
    $element = $tag === 'ul' ? 'ul' : 'div';
    $stacked = $layout === 'list';
@endphp

{{-- Lays cards out as a grid of one to four columns or as a single list; the grid rows are as tall as their tallest card because every card fills its cell. Use tag="ul" with cards of tag="li" for a real list. --}}
<{{ $element }} @if ($element === 'ul') role="list" @endif {{ $attributes->class(['grid items-stretch', 'grid-cols-1' => $stacked, $grids[$columns] ?? $grids[3] => ! $stacked, $gaps[$gap] ?? $gaps['md']]) }} data-card-group="{{ $stacked ? 'list' : $columns }}">{{ $slot }}</{{ $element }}>
