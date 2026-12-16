@props(['value', 'single' => false])

@php
    // Five stars filled in proportion to the average (4.8 fills four stars and 80% of the fifth). One star takes 24 units and its
    // drawing (a plain five-point star with sharp corners, no outline) spans units 2 to 22, so the fill edge sits inside the drawing; the view box is cropped to the drawing (no side gaps).
    $filled = max(0.0, min(5.0, (float) $value));
    $whole = (int) floor($filled);
    $part = $filled - $whole;
    $fillEdge = $whole >= 5 ? 120 : $whole * 24 + ($part > 0 ? 2 + $part * 20 : 0);
    // One star (the product card) fills in the same proportion: the whole scale of five spread over its one drawing.
    $fillEdge = $single ? 2 + ($filled / 5) * 20 : $fillEdge;
    $drawn = $single ? 1 : 5;
    // Only a fraction needs the clip path. A whole value draws its gold stars once and the grey ones where gold is not, so a page
    // full of the same rating (every card of a listing at 5.0) carries no clip path, and no id twice.
    $clipped = $single ? $filled > 0.0 && $filled < 5.0 : $part > 0.0;
    $gold = $single ? ($filled >= 5.0 ? 1 : 0) : $whole;
    $starPath = 'M12.00 2.00L14.59 8.93L21.99 9.26L16.19 13.86L18.17 20.99L12.00 16.91L5.83 20.99L7.81 13.86L2.01 9.26L9.41 8.93Z';
    $clipId = ($single ? 'star-' : 'stars-').str_replace('.', '-', number_format($filled, 2, '.', ''));
@endphp

<svg {{ $attributes->class('h-4 w-auto shrink-0') }} viewBox="{{ $single ? '2 2 20 20' : '2 2 116 20' }}" fill="currentColor" aria-hidden="true" data-stars="{{ number_format($filled, 2, '.', '') }}">
    @if ($clipped)
        <defs>
            <clipPath id="{{ $clipId }}"><rect width="{{ number_format($fillEdge, 2, '.', '') }}" height="24" /></clipPath>
        </defs>
        <g class="text-border-strong">
            @for ($star = 0; $star < $drawn; $star++)
                <path transform="translate({{ $star * 24 }} 0)" d="{{ $starPath }}" />
            @endfor
        </g>
        <g class="text-rating" clip-path="url(#{{ $clipId }})">
            @for ($star = 0; $star < $drawn; $star++)
                <path transform="translate({{ $star * 24 }} 0)" d="{{ $starPath }}" />
            @endfor
        </g>
    @else
        @if ($gold < $drawn)
            <g class="text-border-strong">
                @for ($star = $gold; $star < $drawn; $star++)
                    <path transform="translate({{ $star * 24 }} 0)" d="{{ $starPath }}" />
                @endfor
            </g>
        @endif
        @if ($gold > 0)
            <g class="text-rating">
                @for ($star = 0; $star < $gold; $star++)
                    <path transform="translate({{ $star * 24 }} 0)" d="{{ $starPath }}" />
                @endfor
            </g>
        @endif
    @endif
</svg>
