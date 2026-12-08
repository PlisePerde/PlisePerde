@php
    $designTokens = app(\App\Services\Store\DesignTokens::class);
    $scales = app(\App\Services\Store\Preview\TokenScales::class);
    $catalogue = $designTokens->catalogue();
    $colours = new \App\Services\Store\ColorResolver($designTokens->resolvable());
    $contrast = app(\App\Services\Store\ContrastChecker::class);
    $issues = app(\App\Services\Store\TokenValidator::class)->validate($catalogue, $designTokens->duplicates());
    $hex = static function (array $c): string {
        $text = sprintf('#%02x%02x%02x', (int) round($c['r']), (int) round($c['g']), (int) round($c['b']));

        return $c['a'] < 1 ? $text.sprintf('%02x', (int) round($c['a'] * 255)) : $text;
    };
    $preview = static function (array $entry) use ($colours, $hex): string {
        if ($entry['type'] !== 'color') {
            return $entry['value'];
        }

        try {
            return $hex($colours->resolve($entry['value']));
        } catch (\InvalidArgumentException) {
            return $entry['value'];
        }
    };
    $familyTitles = ['color' => 'Colour', 'text' => 'Type scale', 'font' => 'Font family', 'spacing' => 'Spacing and size', 'container' => 'Container', 'radius' => 'Radius', 'shadow' => 'Shadow', 'z' => 'Layers (z-index)', 'duration' => 'Motion duration', 'ease' => 'Motion easing', 'focus' => 'Focus ring', 'tracking' => 'Letter spacing', 'leading' => 'Line height roles', 'aspect' => 'Aspect ratio', 'icon' => 'Icon size', 'opacity' => 'Opacity', 'border' => 'Border width', 'breakpoint' => 'Breakpoint', 'button' => 'Button', 'input' => 'Field', 'alert' => 'Alert', 'card' => 'Card', 'badge' => 'Badge', 'link' => 'Link', 'tab' => 'Tab', 'dialog' => 'Dialog', 'toast' => 'Toast'];
    $metaColumns = ['name' => 'Token', 'type' => 'Type', 'unit' => 'Unit', 'tier' => 'Tier', 'role' => 'Role', 'reference' => 'Aliases', 'value' => 'Value', 'description' => 'Description'];
    $families = [];
    foreach ($catalogue as $entry) {
        $families[$entry['family']][] = ['name' => $entry['name'], 'type' => $entry['type'], 'unit' => $entry['unit'], 'tier' => $entry['tier'], 'role' => $entry['role'], 'reference' => (string) $entry['reference'], 'value' => $preview($entry), 'description' => $entry['description']];
    }
    ksort($families);
    $chain = [];
    $cursor = '--button-primary-bg';
    while ($cursor !== null && isset($catalogue[$cursor]) && count($chain) < 8) {
        $chain[] = $catalogue[$cursor];
        $cursor = $catalogue[$cursor]['reference'];
    }
    $tierNotes = ['primitive' => 'Raw palette, scale and family. A component never names one.', 'semantic' => 'A role: action, border, text, surface, link, focus. Themes change roles.', 'component' => 'One part of one component. Aliases a semantic token only.'];
    $tierCounts = array_count_values(array_column($catalogue, 'tier'));
    $spacingSteps = ['1' => 'w-1', '2' => 'w-2', '3' => 'w-3', '4' => 'w-4', '6' => 'w-6', '8' => 'w-8', '12' => 'w-12', '16' => 'w-16'];
    $spacingUnit = $scales->spacingUnit();
    $trackingSteps = ['tracking-tight' => 'tracking-tight', 'tracking-normal' => 'tracking-normal', 'tracking-wide' => 'tracking-wide', 'tracking-wider' => 'tracking-wider', 'tracking-mono-label' => 'tracking-mono-label'];
    $aspectSteps = ['aspect-product' => 'aspect-product', 'aspect-card' => 'aspect-card', 'aspect-hero' => 'aspect-hero', 'aspect-video' => 'aspect-video', 'aspect-portrait' => 'aspect-portrait'];
    $opacityClasses = ['faint' => 'opacity-(--opacity-faint)', 'overlay' => 'opacity-(--opacity-overlay)', 'scrim' => 'opacity-(--opacity-scrim)', 'scrim-strong' => 'opacity-(--opacity-scrim-strong)', 'disabled' => 'opacity-(--opacity-disabled)', 'muted' => 'opacity-(--opacity-muted)'];
    $borderClasses = ['hairline' => 'border-t-(length:--border-width-hairline)', 'medium' => 'border-t-(length:--border-width-medium)', 'heavy' => 'border-t-(length:--border-width-heavy)'];
    $typeColumns = ['class' => 'Role', 'size' => 'Size', 'line' => 'Line', 'weight' => 'Weight', 'aliases' => 'Earlier names'];
    $typeRoles = $scales->typeRoles();
    $typeAliases = $scales->typeAliases();
    $typeRows = array_map(static fn (array $role): array => ['class' => $role['class'], 'size' => $role['size'].'px', 'line' => $role['line'].'px', 'weight' => $role['weight'], 'aliases' => implode(', ', array_keys($typeAliases, $role['class'], true))], $typeRoles);
    $spacingColumns = ['name' => 'Token', 'value' => 'Value', 'wider' => 'Wider screens', 'description' => 'Use'];
    $contrastColumns = ['name' => 'Pair', 'fg' => 'Foreground', 'bg' => 'Background', 'ratio' => 'Ratio', 'required' => 'Needs', 'level' => 'Level', 'result' => 'Result'];
    $contrastTables = [];
    foreach ([\App\Services\Store\DesignTokens::THEME_DEFAULT => 'Default theme', \App\Services\Store\DesignTokens::THEME_HIGH_CONTRAST => 'High-contrast theme'] as $theme => $themeTitle) {
        $rows = [];
        foreach ($contrast->report($theme) as $row) {
            $rows[] = ['name' => $row['name'], 'fg' => $row['fg'], 'bg' => $row['bg'], 'ratio' => sprintf('%.2f:1', $row['ratio']), 'required' => sprintf('%.1f:1', $row['required']), 'level' => $row['level'], 'result' => $row['pass'] ? 'Pass' : 'Fail'];
        }
        $contrastTables[$theme] = ['title' => $themeTitle, 'rows' => $rows, 'summary' => $contrast->summary($theme)];
    }
    $stateKinds = [
        'Primary action' => ['kind' => 'primary', 'states' => ['rest', 'hover', 'active', 'focus', 'disabled']],
        'Secondary action' => ['kind' => 'secondary', 'states' => ['rest', 'hover', 'active', 'focus', 'disabled']],
        'Text link' => ['kind' => 'link', 'states' => ['rest', 'hover', 'active', 'visited', 'focus']],
        'Field' => ['kind' => 'field', 'states' => ['rest', 'hover', 'focus', 'error', 'readonly', 'disabled']],
        'Tab' => ['kind' => 'tab', 'states' => ['rest', 'hover', 'active', 'selected', 'focus']],
        'Card' => ['kind' => 'card', 'states' => ['rest', 'hover']],
    ];
    $demoThemes = [\App\Services\Store\DesignTokens::THEME_DEFAULT => 'Default', \App\Services\Store\DesignTokens::THEME_HIGH_CONTRAST => 'High contrast'];
@endphp

<section class="specimen-groups" data-styleguide-tokens>
    <div class="flex flex-col gap-4">
    <x-store.section-heading number="00" eyebrow="Token" title="Design tokens" />
    <p class="max-w-prose text-gray-700">Every value below is read from the <code class="tabular-nums">@theme</code> blocks of the stylesheets and every description from <code class="tabular-nums">config/design-tokens.php</code>, so this page can never show something the site does not use.</p>
    <div class="max-w-prose" data-token-validator>
        @if ($issues === [])
            <x-store.alert variant="success">Validator: {{ count($catalogue) }} tokens checked, 0 issues. Aliases resolve, tiers hold, every token has a type, a unit and both theme values.</x-store.alert>
        @else
            <x-store.alert variant="danger">Validator: {{ count($catalogue) }} tokens checked, {{ count($issues) }} issues. First: {{ $issues[0]['token'] }} ({{ $issues[0]['code'] }}).</x-store.alert>
        @endif
    </div>
    </div>

    <div class="flex flex-col gap-4" data-token-tiers>
    <h3 class="heading-card">Three tiers</h3>
    <p class="max-w-prose text-gray-700">A value is written once. A role names it. A component reads the role, never the value, so a theme or a brand changes in one place. Example chain, rendered from the real tokens: <span class="tabular-nums text-xs">color.primary.600 → color.action-primary → button.primary-bg</span>.</p>
    <ol class="grid grid-cols-1 gap-3 lg:grid-cols-3">
        @foreach ($tierNotes as $tierName => $tierNote)
            <li class="flex flex-col gap-1 border border-gray-200 p-3" data-token-tier="{{ $tierName }}">
                <span class="mono-label">{{ $tierName }} · {{ $tierCounts[$tierName] ?? 0 }}</span>
                <span class="text-sm">{{ $tierNote }}</span>
            </li>
        @endforeach
    </ol>
    <ol class="flex flex-col gap-2 lg:flex-row lg:items-stretch" data-token-chain>
        @foreach (array_reverse($chain) as $step)
            <li class="flex flex-1 items-center gap-3 border border-gray-200 p-2">
                <svg class="size-10 shrink-0 border border-gray-200" aria-hidden="true"><rect width="100%" height="100%" fill="var({{ $step['name'] }})" /></svg>
                <span class="min-w-0 flex-1"><span class="block break-all tabular-nums text-xs">{{ $step['name'] }}</span><span class="block break-all text-xs text-gray-600">{{ $step['tier'] }} · {{ $preview($step) }}</span></span>
            </li>
        @endforeach
    </ol>
    </div>

    <div class="flex flex-col gap-4">
    <h3 class="heading-card">Colour</h3>
    <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($catalogue as $name => $entry)
            @continue ($entry['family'] !== 'color')
            <li class="flex min-w-0 items-center gap-3 border border-gray-200 p-2" data-token-swatch="{{ $name }}">
                <svg class="size-10 shrink-0 border border-gray-200" aria-hidden="true"><rect width="100%" height="100%" fill="var({{ $name }})" /></svg>
                <span class="min-w-0 flex-1"><span class="block break-all tabular-nums text-xs">{{ $name }}</span><span class="block break-all text-xs text-gray-600">{{ $entry['tier'] }} · {{ $preview($entry) }}</span></span>
            </li>
        @endforeach
    </ul>
    </div>

    <div class="flex flex-col gap-4" data-token-states>
    <h3 class="heading-card">Interaction states</h3>
    <p class="max-w-prose text-gray-700">Hover, pressed, selected, disabled, visited, readonly and focus each have a semantic token and a component token. The samples below force the state with <code class="tabular-nums">data-token-state</code>, so every state is on screen without moving a pointer.</p>
    @foreach ($stateKinds as $stateTitle => $stateKind)
        <div class="flex flex-col gap-2" data-token-state-row="{{ $stateKind['kind'] }}">
            <h4 class="mono-label">{{ $stateTitle }}</h4>
            <ul class="flex flex-wrap items-end gap-4">
                @foreach ($stateKind['states'] as $state)
                    <li class="flex flex-col items-start gap-1"><span class="token-sample" data-token-kind="{{ $stateKind['kind'] }}" data-token-state="{{ $state }}">{{ $stateKind['kind'] === 'field' ? 'Placeholder' : 'Sample' }}</span><span class="tabular-nums text-xs text-gray-600">{{ $state }}</span></li>
                @endforeach
            </ul>
        </div>
    @endforeach
    </div>

    <div class="flex flex-col gap-4" data-token-contrast>
    <h3 class="heading-card">Contrast</h3>
    <p class="max-w-prose text-gray-700">Every foreground and background pair the storefront draws, resolved from the tokens (WCAG 2.2). Text needs 4.5:1, interface parts 3:1; the high-contrast theme asks for 7:1 on text. A pair that fails stops the build.</p>
    @foreach ($contrastTables as $theme => $table)
        <div class="flex flex-col gap-2" data-token-contrast-theme="{{ $theme }}">
            <p class="mono-label">{{ $table['title'] }} · {{ $table['summary']['pass'] }} pass · {{ $table['summary']['fail'] }} fail</p>
            <x-store.data-table :caption="$table['title']" :columns="$contrastColumns" :rows="$table['rows']" :tabular="['fg', 'bg']" :numeric="['ratio', 'required']" />
        </div>
    @endforeach
    </div>

    <div class="flex flex-col gap-4" data-token-themes>
    <h3 class="heading-card">Themes</h3>
    <p class="max-w-prose text-gray-700">The storefront has a default light theme and a high-contrast theme: stronger borders, darker muted text and status colours, a thicker focus ring. It turns on with the visitor's setting (<code class="tabular-nums">prefers-contrast: more</code>) or with <code class="tabular-nums">data-theme="high-contrast"</code> on any element. Forced-colours mode (Windows High Contrast) swaps in system colours; borders, focus and the selected tab keep a visible shape. A dark theme is intentionally not shipped: the storefront is light only (AGENTS.md).</p>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($demoThemes as $theme => $themeTitle)
            <div class="flex flex-col gap-4 border border-border bg-surface p-4 text-text-body" data-theme="{{ $theme }}" data-token-theme-demo="{{ $theme }}">
                <p class="mono-label">{{ $themeTitle }}</p>
                <div class="flex flex-wrap gap-2">
                    <x-store.button>Primary</x-store.button>
                    <x-store.button variant="secondary">Secondary</x-store.button>
                    <x-store.button variant="dark">Dark</x-store.button>
                    <x-store.button variant="danger">Danger</x-store.button>
                    <x-store.button aria-disabled="true">Disabled</x-store.button>
                </div>
                <x-store.input :name="'demo-'.$theme" placeholder="Field" aria-label="{{ $themeTitle }} field" />
                <x-store.input :name="'demo-error-'.$theme" error="Required" aria-label="{{ $themeTitle }} field with error" />
                <p><x-store.link href="#main" class="link-text">A text link</x-store.link> · <x-store.badge>New</x-store.badge> <x-store.badge variant="sale">Sale</x-store.badge> <x-store.badge variant="cart-discount">Discount</x-store.badge></p>
                <x-store.alert>Information message</x-store.alert>
                <x-store.alert variant="success">Saved</x-store.alert>
                <x-store.alert variant="warning">Stock is running low</x-store.alert>
                <x-store.alert variant="danger">Something went wrong</x-store.alert>
            </div>
        @endforeach
    </div>
    </div>

    <div class="flex min-w-0 flex-col gap-4" data-token-type-roles>
    <h3 class="heading-card">Type roles</h3>
    <p class="max-w-prose text-gray-700">One role per kind of text; the sizes below are computed from the <code class="tabular-nums">--type-*</code> tokens.</p>
    <div class="flex flex-col border-t border-gray-200">
        @foreach ($typeRoles as $role)
            <p class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 border-b border-gray-200 py-2" data-type-role="{{ $role['role'] }}"><span class="{{ $role['class'] }} min-w-0 break-words">Pleated blind, made to measure · 2.450 TL</span><span class="type-data">{{ $role['class'] }} · {{ $role['size'] }} / {{ $role['line'] }}px · {{ $role['weight'] }}</span></p>
        @endforeach
        @foreach ($typeAliases as $class => $role)
            <p class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 border-b border-gray-200 py-2" data-type-alias="{{ $class }}"><span class="{{ $class }} min-w-0 break-words">Pleated blind, made to measure · 2.450 TL</span><span class="type-data">{{ $class }} = {{ $role }}</span></p>
        @endforeach
    </div>
    <x-store.data-table caption="Type roles" :columns="$typeColumns" :rows="$typeRows" :tabular="['class', 'aliases']" :numeric="['size', 'line', 'weight']" />
    </div>

    <div class="flex min-w-0 flex-col gap-4" data-token-spacing-roles>
    <h3 class="heading-card">Spacing and size roles</h3>
    <x-store.data-table caption="Spacing and size roles" :columns="$spacingColumns" :rows="$scales->spacingRoles()" :tabular="['name', 'value']" />
    </div>

    <div class="flex flex-col gap-4">
    <h3 class="heading-card">Type scale</h3>
    <div class="flex flex-col border-t border-gray-200">
        @foreach (['text-xs', 'text-sm', 'text-lg', 'text-xl', 'text-2xl'] as $class)
            <p class="{{ $class }} flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 border-b border-gray-200 py-2"><span>The quick brown fox jumps over the lazy dog</span><span class="type-data">{{ $class }} · {{ $scales->label($catalogue['--'.$class]['value']) }}</span></p>
        @endforeach
    </div>
    </div>

    <div class="flex flex-col gap-4" data-token-tracking>
    <h3 class="heading-card">Letter spacing and line height</h3>
    <div class="flex flex-col border-t border-gray-200">
        @foreach ($trackingSteps as $label => $class)
            <p class="{{ $class }} flex flex-wrap items-baseline justify-between gap-4 border-b border-gray-200 py-2 text-sm uppercase"><span class="min-w-0 wrap-anywhere">Pleated blind, made to measure</span><span class="min-w-0 wrap-anywhere tabular-nums text-xs normal-case tracking-normal text-gray-600">{{ $label }}</span></p>
        @endforeach
    </div>
    <p class="max-w-prose text-sm leading-(--leading-prose)">Line height roles: <span class="tabular-nums text-xs">leading-heading {{ $catalogue['--leading-heading']['value'] }}</span> for headings that wrap, <span class="tabular-nums text-xs">leading-label {{ $catalogue['--leading-label']['value'] }}</span> for captions and mono labels, <span class="tabular-nums text-xs">leading-prose {{ $catalogue['--leading-prose']['value'] }}</span> for long editor text such as this line.</p>
    </div>

    <div class="flex flex-col gap-4">
    <h3 class="heading-card">Spacing ({{ $spacingUnit }}px base)</h3>
    <ul class="flex flex-col gap-2">
        @foreach ($spacingSteps as $step => $class)
            <li class="flex items-center gap-3"><span class="w-8 tabular-nums text-xs text-gray-600">{{ $step }}</span><span class="block h-3 bg-primary-600 {{ $class }}"></span><span class="tabular-nums text-xs text-gray-600">{{ (int) $step * $spacingUnit }}px</span></li>
        @endforeach
    </ul>
    </div>

    <div class="flex flex-col gap-4">
    <h3 class="heading-card">Control sizes, icon sizes, opacity and line widths</h3>
    <div class="flex flex-col items-start gap-1"><span class="tap block w-44 max-w-full border border-gray-500"></span><span class="tabular-nums text-xs text-gray-600">control / tap {{ $scales->label($catalogue['--spacing-tap']['value']) }}</span></div>
    @include('store.styleguide.partials.icon-scale')
    <ul class="flex flex-wrap items-end gap-6" data-token-opacity>
        @foreach ($scales->scale('--opacity-') as $step)
            <li class="flex flex-col gap-1"><span class="{{ $opacityClasses[$step['suffix']] ?? '' }} block size-10 bg-gray-950"></span><span class="tabular-nums text-xs text-gray-600">opacity-{{ $step['suffix'] }} {{ $step['value'] }}</span></li>
        @endforeach
    </ul>
    <ul class="flex flex-wrap items-end gap-6" data-token-borders>
        @foreach ($scales->scale('--border-width-') as $step)
            <li class="flex flex-col gap-1"><span class="{{ $borderClasses[$step['suffix']] ?? 'border-t' }} block h-0 w-24 border-gray-950"></span><span class="tabular-nums text-xs text-gray-600">{{ $step['suffix'] }} {{ $step['value'] }}</span></li>
        @endforeach
    </ul>
    </div>

    <div class="flex flex-col gap-4" data-token-aspect>
    <h3 class="heading-card">Aspect ratios</h3>
    <ul class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        @foreach ($aspectSteps as $label => $class)
            <li class="flex flex-col gap-1"><span class="{{ $class }} blueprint block border border-gray-200"></span><span class="tabular-nums text-xs text-gray-600">{{ $label }} · {{ $catalogue['--'.$label]['value'] }}</span></li>
        @endforeach
    </ul>
    </div>

    @foreach ($families as $family => $rows)
        <x-store.data-table :caption="$familyTitles[$family] ?? $family" :columns="$metaColumns" :rows="$rows" :tabular="['name', 'reference', 'value']" />
    @endforeach
</section>
