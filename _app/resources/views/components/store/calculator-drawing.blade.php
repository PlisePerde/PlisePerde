@props(['widthMm', 'heightMm', 'billedWidthMm', 'billedHeightMm', 'widthLabel', 'heightLabel', 'label'])

@php
    // The window as the price calculator sees it (spec 104): the typed size drawn solid in its own proportion, the size it is billed at
    // (rounded up) as a dashed outline around it, and two dimension lines with the typed figures. One scale for both, so the rounding
    // shows as the gap between the two outlines.
    $areaWidth = 300;
    $areaHeight = 196;
    $left = 20;
    $top = 14;
    $scale = min($areaWidth / max(1, $billedWidthMm), $areaHeight / max(1, $billedHeightMm));
    $billedWidth = round($billedWidthMm * $scale, 1);
    $billedHeight = round($billedHeightMm * $scale, 1);
    $width = round($widthMm * $scale, 1);
    $height = round($heightMm * $scale, 1);
    $pleat = 7;
    $below = $top + $billedHeight + 18;
    $beside = $left + $billedWidth + 18;
    $rounded = $billedWidthMm !== $widthMm || $billedHeightMm !== $heightMm;
@endphp

<svg viewBox="0 0 440 {{ (int) ceil($below + 30) }}" role="img" aria-label="{{ $label }}" focusable="false" fill="none" stroke="currentColor" {{ $attributes->class('calc-drawing') }} data-calculator-drawing>
    @if ($rounded)
        <rect x="{{ $left }}" y="{{ $top }}" width="{{ $billedWidth }}" height="{{ $billedHeight }}" class="calc-drawing-billed" stroke-dasharray="5 5" stroke-width="1.5" />
    @endif
    <rect x="{{ $left }}" y="{{ $top }}" width="{{ $width }}" height="{{ $height }}" class="calc-drawing-blind" stroke-width="2" />
    <rect x="{{ $left }}" y="{{ $top }}" width="{{ $width }}" height="6" fill="currentColor" stroke="none" />
    <g class="calc-drawing-pleats" stroke-width="1">
        @for ($line = $top + 6 + $pleat; $line < $top + $height - 4; $line += $pleat)
            <line x1="{{ $left + 2 }}" x2="{{ $left + $width - 2 }}" y1="{{ $line }}" y2="{{ $line }}" />
        @endfor
    </g>
    <g class="calc-drawing-measure" stroke-width="1.25">
        <line x1="{{ $left }}" x2="{{ $left + $width }}" y1="{{ $below }}" y2="{{ $below }}" />
        <line x1="{{ $left }}" x2="{{ $left }}" y1="{{ $below - 6 }}" y2="{{ $below + 6 }}" />
        <line x1="{{ $left + $width }}" x2="{{ $left + $width }}" y1="{{ $below - 6 }}" y2="{{ $below + 6 }}" />
        <line x1="{{ $beside }}" x2="{{ $beside }}" y1="{{ $top }}" y2="{{ $top + $height }}" />
        <line x1="{{ $beside - 6 }}" x2="{{ $beside + 6 }}" y1="{{ $top }}" y2="{{ $top }}" />
        <line x1="{{ $beside - 6 }}" x2="{{ $beside + 6 }}" y1="{{ $top + $height }}" y2="{{ $top + $height }}" />
        <text x="{{ $left + $width / 2 }}" y="{{ $below + 22 }}" text-anchor="middle" fill="currentColor" stroke="none" font-size="15" font-weight="600" font-family="inherit">{{ $widthLabel }}</text>
        <text x="{{ $beside + 10 }}" y="{{ $top + $height / 2 + 5 }}" fill="currentColor" stroke="none" font-size="15" font-weight="600" font-family="inherit">{{ $heightLabel }}</text>
    </g>
</svg>
