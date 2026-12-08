@props(['kind' => 'hint', 'tone' => 'muted', 'size' => null, 'as' => 'p', 'live' => false])

@php
    $kinds = [
        'hint' => ['size' => 'sm', 'classes' => ''],
        'caption' => ['size' => 'xs', 'classes' => ''],
        'legal' => ['size' => 'xs', 'classes' => 'max-w-prose leading-relaxed'],
    ];
    $chosen = $kinds[$kind] ?? $kinds['hint'];
    $sizes = ['xs' => 'text-xs', 'sm' => 'text-sm'];
    $tones = [
        'muted' => 'text-text-muted',
        'subtle' => 'text-text-subtle',
        'body' => 'text-text-body',
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
    ];
    $element = in_array($as, ['p', 'span', 'small', 'figcaption', 'div'], true) ? $as : 'p';
    $classes = [$sizes[$size ?? $chosen['size']] ?? $sizes['sm'], $chosen['classes'] => $chosen['classes'] !== '', $tones[$tone] ?? $tones['muted']];
    $role = $live ? ($tone === 'danger' ? 'alert' : 'status') : null;
@endphp

{{-- The one place for small print (design-system.md §8): a field hint, a caption or legal text, in a size and a tone from the scale. A message that appears after an action is a live region. --}}
<{{ $element }} @if ($role !== null) role="{{ $role }}" @endif {{ $attributes->class($classes) }} data-helper-text="{{ $kind }}">{{ $slot }}</{{ $element }}>
