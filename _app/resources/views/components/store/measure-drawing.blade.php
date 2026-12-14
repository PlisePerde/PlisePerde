@props(['figure' => '404'])

{{-- A window drawn as a measured blueprint: the blind is half lowered, the rest is dashed, and the height is the one thing nobody knows. It carries no words, so it needs no translation (design-system.md, measure-drawing). --}}
<svg viewBox="0 0 480 350" role="presentation" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" {{ $attributes->class('measure-drawing text-text-strong') }}>
    <rect x="150" y="50" width="200" height="240" stroke-width="2" />
    <rect x="160" y="60" width="180" height="220" />
    <rect x="160" y="60" width="180" height="9" fill="currentColor" />
    <g class="text-text-body">
        <line x1="162" x2="338" y1="78" y2="78" />
        <line x1="162" x2="338" y1="87" y2="87" />
        <line x1="162" x2="338" y1="96" y2="96" />
        <line x1="162" x2="338" y1="105" y2="105" />
        <line x1="162" x2="338" y1="114" y2="114" />
        <line x1="162" x2="338" y1="123" y2="123" />
        <line x1="162" x2="338" y1="132" y2="132" />
        <line x1="162" x2="338" y1="141" y2="141" />
    </g>
    <rect x="160" y="150" width="180" height="6" fill="currentColor" />
    <line x1="328" x2="328" y1="69" y2="172" />
    <circle cx="328" cy="177" r="4" />
    <g class="measure-drawing-missing text-text-muted" stroke-dasharray="4 5">
        <line x1="162" x2="338" y1="159" y2="159" />
        <line x1="162" x2="338" y1="168" y2="168" />
        <line x1="162" x2="338" y1="177" y2="177" />
        <line x1="162" x2="338" y1="186" y2="186" />
        <line x1="162" x2="338" y1="195" y2="195" />
        <line x1="162" x2="338" y1="204" y2="204" />
        <line x1="162" x2="338" y1="213" y2="213" />
        <line x1="162" x2="338" y1="222" y2="222" />
        <line x1="162" x2="338" y1="231" y2="231" />
        <line x1="162" x2="338" y1="240" y2="240" />
        <line x1="162" x2="338" y1="249" y2="249" />
        <line x1="162" x2="338" y1="258" y2="258" />
        <line x1="162" x2="338" y1="267" y2="267" />
    </g>
    <g class="text-action-primary" stroke-width="1.5">
        <line x1="150" x2="150" y1="296" y2="326" />
        <line x1="350" x2="350" y1="296" y2="326" />
        <line x1="150" x2="350" y1="318" y2="318" />
        <line x1="144" x2="156" y1="324" y2="312" />
        <line x1="344" x2="356" y1="324" y2="312" />
        <line x1="144" x2="100" y1="50" y2="50" />
        <line x1="144" x2="100" y1="290" y2="290" />
        <line x1="108" x2="108" y1="50" y2="290" />
        <line x1="102" x2="114" y1="56" y2="44" />
        <line x1="102" x2="114" y1="296" y2="284" />
        <rect x="212" y="304" width="76" height="28" fill="var(--color-surface)" stroke="none" />
        <rect x="94" y="152" width="28" height="56" fill="var(--color-surface)" stroke="none" />
        <text x="250" y="325" text-anchor="middle" fill="currentColor" stroke="none" font-size="22" font-weight="600" font-family="inherit">{{ $figure }}</text>
        <text x="108" y="190" text-anchor="middle" fill="currentColor" stroke="none" font-size="26" font-weight="600" font-family="inherit">?</text>
    </g>
</svg>
