@props(['widthMm', 'heightMm', 'fabric' => null, 'profile' => null, 'framed' => true])

{{-- A simple drawing in the chosen proportion and colours (W-12): not a photo. Framed, it says so in a caption; bare, it is the drawing alone, set into a layout of the page. --}}
@php
    $box = 100;
    $scale = $box / max(1, max($widthMm, $heightMm));
    $width = max(8, (int) round($widthMm * $scale));
    $height = max(8, (int) round($heightMm * $scale));
    $pleat = 4;
@endphp
@if ($framed)
<figure {{ $attributes->class('flex flex-col items-center gap-2 border border-border p-4') }} data-blind-preview>
@endif
    <svg @unless ($framed) {{ $attributes }} data-blind-preview @endunless viewBox="0 0 {{ $width + 4 }} {{ $height + 4 }}" role="img" aria-label="{{ __('wizard_details.preview_label') }}" class="max-h-56 w-full">
        <rect x="0.5" y="0.5" width="{{ $width + 3 }}" height="{{ $height + 3 }}" fill="none" class="stroke-border-strong" stroke-width="1" />
        <rect x="2" y="2" width="{{ $width }}" height="{{ $height }}" @if ($fabric !== null) fill="{{ $fabric }}" @else class="fill-track" @endif />
        @for ($line = $pleat; $line < $height; $line += $pleat)
            <rect x="2" y="{{ 2 + $line }}" width="{{ $width }}" height="0.6" class="fill-text-strong" opacity="0.14" />
        @endfor
        <rect x="2" y="2" width="{{ $width }}" height="3" @if ($profile !== null) fill="{{ $profile }}" @else class="fill-text-subtle" @endif />
        <rect x="2" y="{{ $height - 1 }}" width="{{ $width }}" height="3" @if ($profile !== null) fill="{{ $profile }}" @else class="fill-text-subtle" @endif />
    </svg>
@if ($framed)
    <figcaption class="text-xs text-text-muted">{{ __('wizard_details.preview_note') }}</figcaption>
</figure>
@endif
