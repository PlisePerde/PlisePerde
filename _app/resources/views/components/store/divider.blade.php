@props(['orientation' => 'horizontal', 'label' => null, 'spacing' => 'md', 'strong' => false, 'decorative' => false])

@php
    $vertical = $orientation === 'vertical';
    $gaps = [
        'none' => $vertical ? 'mx-0' : 'my-0',
        'sm' => $vertical ? 'mx-2' : 'my-2',
        'md' => $vertical ? 'mx-4' : 'my-4',
        'lg' => $vertical ? 'mx-6' : 'my-6',
    ];
    $gap = $gaps[$spacing] ?? $gaps['md'];
    $line = $strong ? 'border-border-strong' : 'border-border';
@endphp

{{-- A rule between parts of a page (design-system.md §8): a plain hr when it is horizontal and has no label, otherwise a separator with its orientation. A decorative rule is hidden from assistive technology. --}}
@if ($vertical)
    <span {{ $attributes->class(['inline-block w-0 self-stretch border-s', $line, $gap]) }} @if ($decorative) aria-hidden="true" @else role="separator" aria-orientation="vertical" @endif data-divider="vertical"></span>
@elseif ($label !== null)
    <div {{ $attributes->class(['flex items-center gap-3', $gap]) }} @if ($decorative) role="presentation" @else role="separator" aria-label="{{ $label }}" @endif data-divider="labelled">
        <span class="min-w-4 flex-1 border-t {{ $line }}" aria-hidden="true"></span>
        <span class="type-eyebrow min-w-0 break-words text-center" aria-hidden="true">{{ $label }}</span>
        <span class="min-w-4 flex-1 border-t {{ $line }}" aria-hidden="true"></span>
    </div>
@else
    <hr {{ $attributes->class(['border-0 border-t', $line, $gap]) }} @if ($decorative) role="presentation" @endif data-divider="horizontal">
@endif
