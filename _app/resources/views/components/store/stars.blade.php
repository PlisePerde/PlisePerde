@props(['value', 'single' => false])

@php
    // Five stars filled in proportion to the average (4.8 fills four stars and 80% of the fifth). One star takes 24 units and its
    // drawing spans units 2 to 22, so the fill edge sits inside the drawing; the view box is cropped to the drawing (no side gaps).
    $filled = max(0.0, min(5.0, (float) $value));
    $whole = (int) floor($filled);
    $part = $filled - $whole;
    $fillEdge = $whole >= 5 ? 120 : $whole * 24 + ($part > 0 ? 2 + $part * 20 : 0);
    // One star (the product card) fills in the same proportion: the whole scale of five spread over its one drawing.
    $fillEdge = $single ? 2 + ($filled / 5) * 20 : $fillEdge;
    $drawn = $single ? 1 : 5;
    $starPath = 'M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z';
    $clipId = ($single ? 'star-' : 'stars-').str_replace('.', '-', number_format($filled, 2, '.', ''));
@endphp

<svg {{ $attributes->class('h-4 w-auto shrink-0') }} viewBox="{{ $single ? '2 2 20 20' : '2 2 116 20' }}" fill="none" stroke-width="1.5" stroke="currentColor" aria-hidden="true" data-stars="{{ number_format($filled, 2, '.', '') }}">
    <defs>
        <clipPath id="{{ $clipId }}"><rect width="{{ number_format($fillEdge, 2, '.', '') }}" height="24" /></clipPath>
    </defs>
    <g class="text-border-strong">
        @for ($star = 0; $star < $drawn; $star++)
            <path transform="translate({{ $star * 24 }} 0)" d="{{ $starPath }}" />
        @endfor
    </g>
    <g class="fill-current text-rating" clip-path="url(#{{ $clipId }})">
        @for ($star = 0; $star < $drawn; $star++)
            <path transform="translate({{ $star * 24 }} 0)" d="{{ $starPath }}" />
        @endfor
    </g>
</svg>
