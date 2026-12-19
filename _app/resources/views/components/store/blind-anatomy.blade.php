@props(['numbers' => []])

{{-- The features page's parts drawing (spec 105): a pleated blind in its window, pulled slightly apart, every part a group named by
     its key so the sheet beside it can light it up. The fabric is drawn as folds, a light and a shaded face in turn, the way a pleat
     catches the light. Numbers are the sheet's own (a part the sheet leaves out has no label); the drawing carries no words. --}}
<svg viewBox="0 0 440 470" role="img" aria-label="{{ __('store.features_page.drawing_label') }}" fill="none" stroke="currentColor" stroke-width="1.5" {{ $attributes->class('blind-anatomy text-text-strong') }} data-blind-anatomy>
    <g class="blind-anatomy-window text-text-muted">
        <rect x="80" y="24" width="280" height="384" stroke-width="2" />
        <rect x="92" y="36" width="256" height="360" stroke-width="1" />
        <line x1="268" x2="300" y1="372" y2="340" stroke-width="1" />
        <line x1="284" x2="306" y1="376" y2="354" stroke-width="1" />
    </g>
    <g class="blind-anatomy-part" data-part="mounting">
        <rect x="112" y="44" width="24" height="9" fill="currentColor" />
        <rect x="304" y="44" width="24" height="9" fill="currentColor" />
    </g>
    <g class="blind-anatomy-part" data-part="profile">
        <rect x="98" y="60" width="244" height="13" fill="currentColor" />
        <line x1="98" x2="342" y1="68" y2="68" class="blind-anatomy-groove" stroke-width="1" />
        <rect x="98" y="290" width="244" height="11" fill="currentColor" />
        <rect x="210" y="301" width="20" height="6" fill="currentColor" stroke="none" />
    </g>
    <g class="blind-anatomy-part" data-part="fabric" stroke="none">
        @for ($y = 74; $y < 290; $y += 12)
            <rect x="101" y="{{ $y }}" width="238" height="7" class="blind-anatomy-face" />
            <rect x="101" y="{{ $y + 7 }}" width="238" height="5" class="blind-anatomy-fold" />
        @endfor
        @php
            $left = $right = [];
            for ($y = 74; $y <= 290; $y += 12) {
                $left[] = '101,'.$y;
                $left[] = '95,'.min(290, $y + 7);
                $right[] = '339,'.$y;
                $right[] = '345,'.min(290, $y + 7);
            }
        @endphp
        <polyline points="{{ implode(' ', $left) }}" stroke="currentColor" stroke-width="1" fill="none" />
        <polyline points="{{ implode(' ', $right) }}" stroke="currentColor" stroke-width="1" fill="none" />
    </g>
    <g class="blind-anatomy-part" data-part="cords" stroke-width="1.5" stroke-dasharray="2 3">
        <line x1="150" x2="150" y1="73" y2="290" />
        <line x1="290" x2="290" y1="73" y2="290" />
    </g>
    <g class="blind-anatomy-part text-text-muted" data-part="size">
        <line x1="98" x2="98" y1="312" y2="446" stroke-width="1" />
        <line x1="342" x2="342" y1="312" y2="446" stroke-width="1" />
        <line x1="98" x2="342" y1="438" y2="438" />
        <line x1="92" x2="104" y1="444" y2="432" />
        <line x1="336" x2="348" y1="444" y2="432" />
        <line x1="350" x2="412" y1="60" y2="60" stroke-width="1" />
        <line x1="350" x2="412" y1="301" y2="301" stroke-width="1" />
        <line x1="404" x2="404" y1="60" y2="301" />
        <line x1="398" x2="410" y1="66" y2="54" />
        <line x1="398" x2="410" y1="307" y2="295" />
    </g>
    @foreach ([
        'mounting' => ['y' => 4, 'to' => [112, 48]],
        'profile' => ['y' => 56, 'to' => [98, 66]],
        'fabric' => ['y' => 150, 'to' => [101, 161]],
        'cords' => ['y' => 222, 'to' => [150, 233]],
        'size' => ['y' => 427, 'to' => [98, 438]],
    ] as $key => $callout)
        @if (isset($numbers[$key]))
            <g class="blind-anatomy-callout" data-callout="{{ $key }}">
                <polyline points="36,{{ $callout['y'] + 11 }} {{ max(48, $callout['to'][0] - 24) }},{{ $callout['y'] + 11 }} {{ $callout['to'][0] }},{{ $callout['to'][1] }}" stroke-width="1" />
                <circle cx="{{ $callout['to'][0] }}" cy="{{ $callout['to'][1] }}" r="2.5" fill="currentColor" stroke="none" />
                <rect x="6" y="{{ $callout['y'] }}" width="30" height="22" class="blind-anatomy-tag" stroke-width="1" />
                <text x="21" y="{{ $callout['y'] + 15.5 }}" text-anchor="middle" fill="currentColor" stroke="none" font-size="12" font-weight="600" font-family="inherit" class="tabular-nums">{{ $numbers[$key] }}</text>
            </g>
        @endif
    @endforeach
</svg>
