<?php

declare(strict_types=1);

/*
 * Token METADATA, the single source next to the stylesheets (design-system.md DS-31). The `@theme` blocks stay the authority for every
 * value and for every alias: what a token aliases, and its value in each theme, is read from the CSS. This file states what a token
 * IS: its DTCG type, unit, tier (primitive | semantic | component), role and description, and the theme overrides the high-contrast
 * theme applies. TokenValidator fails when a CSS token has no entry here, when an entry names a missing token, or when the two disagree.
 */

$entries = [];

/**
 * @param  array<string, array{0: string, 1: string}>  $rows  name => [role, description]
 */
$group = static function (string $tier, string $type, string $unit, array $rows) use (&$entries): void {
    foreach ($rows as $name => [$role, $description]) {
        $entries[$name] = ['type' => $type, 'unit' => $unit, 'tier' => $tier, 'role' => $role, 'description' => $description, 'themes' => []];
    }
};

// Primitive tier: raw palette, scales and families. A component never names these.
$group('primitive', 'fontFamily', 'none', [
    '--font-sans' => ['Body and heading typeface', 'The one stack of the shop and the panels, system-ui with the generic fallback (ADR-0739); no web font is downloaded, and there is no monospace face.'],
]);
$group('primitive', 'dimension', 'rem', [
    '--text-xs' => ['Smallest text step', '12px: captions, badges, eyebrows, helper text.'],
    '--text-xs--line-height' => ['Line height of text-xs', '16px, the line box that belongs to the 12px step.'],
    '--text-sm' => ['Compact body step', '14px: dense data, table cells, buttons.'],
    '--text-sm--line-height' => ['Line height of text-sm', '20px, the line box that belongs to the 14px step.'],
    '--text-base' => ['Body step', '14px: the body size of every screen (it equals text-sm by design, ADR-0732).'],
    '--text-base--line-height' => ['Line height of text-base', '20px body line box.'],
    '--text-lg' => ['Section heading step', '16px: section and dialog headings and form fields on phones.'],
    '--text-lg--line-height' => ['Line height of text-lg', '24px.'],
    '--text-xl' => ['Page heading step', '20px: category and product headings and large prices.'],
    '--text-xl--line-height' => ['Line height of text-xl', '28px.'],
    '--text-2xl' => ['Largest text step', '24px: the home campaign heading; nothing is larger.'],
    '--text-2xl--line-height' => ['Line height of text-2xl', '32px.'],
]);
$group('primitive', 'color', 'none', [
    '--color-primary-50' => ['Palest brand tint', 'Selected and discount backgrounds.'],
    '--color-primary-100' => ['Brand tint 100', 'Panel palette step; kept equal to config/store.php.'],
    '--color-primary-200' => ['Brand tint 200', 'Panel palette step; kept equal to config/store.php.'],
    '--color-primary-300' => ['Brand tint 300', 'Panel palette step; kept equal to config/store.php.'],
    '--color-primary-400' => ['Brand tint 400', 'Panel palette step; kept equal to config/store.php.'],
    '--color-primary-500' => ['Brand blue 500', 'Panel palette step; kept equal to config/store.php.'],
    '--color-primary-950' => ['Brand blue 950', 'Panel palette step; kept equal to config/store.php.'],
    '--color-primary-600' => ['Brand blue', 'The brand action colour at rest; white text on it passes 5.2:1.'],
    '--color-primary-700' => ['Brand blue, pressed', 'The next darker brand step used for hover and pressed.'],
    '--color-primary-800' => ['Brand blue, strong', 'Used by the high-contrast theme for actions and links (white on it passes 8.7:1).'],
    '--color-primary-900' => ['Brand blue, strongest', 'Used by the high-contrast theme for hover and pressed.'],
    '--color-brand-secondary' => ['Brand slate', 'The dark brand colour: inverse surfaces and the dark action colour take it.'],
    '--color-brand-secondary-deep' => ['Brand slate, deep', 'A step darker than the brand slate: panels set into an inverse surface take it.'],
    '--color-danger-800' => ['Error red, strong', 'The high-contrast red; passes 7:1 on white.'],
    '--color-success-800' => ['Success green, strong', 'The high-contrast green; passes 7:1 on white.'],
    '--color-warning-800' => ['Warning amber, strong', 'The high-contrast amber; passes 7:1 on white.'],
    '--color-visited-700' => ['Visited-link purple', 'The colour of a link the visitor has already followed.'],
    '--color-gray-50' => ['Neutral palette step 50', 'Alias of Tailwind neutral-50: the palest surface.'],
    '--color-gray-100' => ['Neutral palette step 100', 'Alias of Tailwind neutral-100: sunken surfaces.'],
    '--color-gray-200' => ['Neutral palette step 200', 'Alias of Tailwind neutral-200: hairlines.'],
    '--color-gray-300' => ['Neutral palette step 300', 'Alias of Tailwind neutral-300: subtle borders.'],
    '--color-gray-500' => ['Neutral palette step 500', 'Alias of Tailwind neutral-500: control borders and subtle text.'],
    '--color-gray-600' => ['Neutral palette step 600', 'Alias of Tailwind neutral-600: muted text.'],
    '--color-gray-700' => ['Neutral palette step 700', 'Alias of Tailwind neutral-700: body text.'],
    '--color-gray-900' => ['Neutral palette step 900', 'Alias of Tailwind neutral-900: inverse surfaces.'],
    '--color-gray-950' => ['Neutral palette step 950', 'Alias of Tailwind neutral-950: strong text and scrims.'],
]);
foreach ([50, 100, 200, 300, 500, 600, 700, 900, 950] as $step) {
    $group('primitive', 'color', 'none', ["--color-neutral-{$step}" => ["Tailwind neutral {$step}", 'The Tailwind neutral palette step the gray aliases point to.']]);
}
$group('primitive', 'color', 'none', [
    '--color-white' => ['White', 'Pure white from the Tailwind theme, the page surface.'],
]);
$group('primitive', 'dimension', 'px', [
    '--border-width-hairline' => ['Standard line', 'The 1px line of the shared grid, cards and fields.'],
    '--border-width-medium' => ['Emphasis line', 'The 2px line of the selected tab, the focus ring and heavy rules.'],
    '--border-width-heavy' => ['Heaviest line', 'The 4px line reserved for large separators.'],
]);
foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'] as $step) {
    $group('primitive', 'dimension', 'px', ["--radius-{$step}" => ["Corner radius {$step}", 'Zero: the Sharp language has square corners at every step.']]);
}
foreach (['2xs', 'xs', 'sm', 'md', 'lg', 'xl', '2xl'] as $step) {
    $group('primitive', 'shadow', 'none', ["--shadow-{$step}" => ["Shadow {$step}", 'None: the Sharp language draws depth with lines, not shadows.']]);
}
$group('primitive', 'dimension', 'rem', [
    '--icon-size-xs' => ['Icon 12px', 'Inline marks such as the external-link arrow.'],
    '--icon-size-sm' => ['Icon 16px', 'Icons inside text and alerts.'],
    '--icon-size-md' => ['Icon 20px', 'Icons in buttons and list rows.'],
    '--icon-size-lg' => ['Icon 24px', 'Icons in the app bar and tab bar.'],
    '--icon-size-xl' => ['Icon 32px', 'Icons in empty states and feature tiles.'],
    '--container-page' => ['Page width', 'The maximum content width, 1440px.'],
    '--breakpoint-sm' => ['Breakpoint sm', '640px: large phone.'],
    '--breakpoint-md' => ['Breakpoint md', '768px: tablet.'],
    '--breakpoint-lg' => ['Breakpoint lg', '1024px: the desktop layout starts.'],
    '--breakpoint-xl' => ['Breakpoint xl', '1280px: wide desktop.'],
    '--breakpoint-2xl' => ['Breakpoint 2xl', '1536px: very wide desktop.'],
]);
$group('primitive', 'number', 'none', [
    '--z-sticky' => ['Layer: sticky bars', 'Sticky headers and buy bars.'],
    '--z-shell' => ['Layer: app shell', 'The app bar and tab bar.'],
    '--z-dropdown' => ['Layer: dropdowns', 'Menus and popovers.'],
    '--z-backdrop' => ['Layer: backdrop', 'The scrim behind dialogs and sheets.'],
    '--z-sheet' => ['Layer: dialogs and sheets', 'Dialogs, sheets and drawers.'],
    '--z-toast' => ['Layer: toasts', 'Toasts sit above everything.'],
    '--opacity-faint' => ['Opacity 5%', 'Hairline tints such as the blueprint grid.'],
    '--opacity-overlay' => ['Opacity 12%', 'The ink of the overlay shadow.'],
    '--opacity-disabled' => ['Opacity 50%', 'A control that is switched off.'],
    '--opacity-muted' => ['Opacity 70%', 'Content that steps back, such as a sold-out image.'],
    '--leading-heading' => ['Heading line height', 'Unitless 1.25 for headings that wrap.'],
    '--leading-label' => ['Label line height', 'Unitless 1.4 for eyebrows and captions.'],
    '--leading-prose' => ['Prose line height', 'Unitless 1.65 for long editor text.'],
    '--aspect-product' => ['Product image ratio', '1 / 1: product cards and the gallery.'],
    '--aspect-card' => ['Card image ratio', '4 / 3: category and blog cards.'],
    '--aspect-hero' => ['Hero ratio', '21 / 9: campaign banners on desktop.'],
    '--aspect-video' => ['Video ratio', '16 / 9: product videos and embeds.'],
    '--aspect-portrait' => ['Portrait ratio', '3 / 4: fabric swatch close-ups and lifestyle photos.'],
]);
$group('primitive', 'dimension', 'em', [
    '--tracking-tight' => ['Tight letter spacing', 'Large headings that need to sit closer.'],
    '--tracking-normal' => ['Normal letter spacing', 'The default.'],
    '--tracking-wide' => ['Wide letter spacing', 'Small caps-like text.'],
    '--tracking-wider' => ['Wider letter spacing', 'Uppercase labels.'],
]);
$group('primitive', 'dimension', 'px', [
    '--focus-width' => ['Focus ring thickness', 'The outline width of the keyboard focus ring.'],
    '--focus-offset' => ['Focus ring offset', 'The gap between an element and its focus ring.'],
]);
$group('primitive', 'dimension', 'rem', ['--spacing-tap' => ['Tap target', '44px, the minimum touch target (WCAG 2.5.8).']]);
$group('primitive', 'dimension', 'px', ['--focus-offset-inset' => ['Inset focus ring offset', 'The ring drawn inside an element whose edge would clip an outer one.']]);
$group('primitive', 'number', 'none', [
    '--z-local' => ['Layer: local stacking', 'One step above its neighbours inside a single component.'],
    '--lightbox-zoom' => ['Lightbox zoom', 'How much wider a zoomed picture is drawn.'],
]);
$group('primitive', 'duration', 'ms', [
    '--duration-fast' => ['Fast motion', '120ms: hover and pressed feedback.'],
    '--duration-base' => ['Base motion', '200ms: small reveals.'],
    '--duration-sheet' => ['Sheet motion', '280ms: sheets, drawers and the app and tab bars.'],
]);
$group('primitive', 'cubicBezier', 'none', ['--ease-standard' => ['Standard easing', 'The one easing curve of the storefront.']]);

// Semantic tier: roles. Components read these, so a theme or a brand changes in one place.
$group('semantic', 'color', 'none', [
    '--color-success' => ['Success colour', 'Success text, borders and icons; passes 5:1 on white.'],
    '--color-danger' => ['Danger colour', 'Error text, borders, icons and the sale badge.'],
    '--color-warning' => ['Warning colour', 'Warning text, borders and icons.'],
    '--color-rating' => ['Rating star colour', 'The filled stars of a product rating.'],
    '--color-info' => ['Information colour', 'Informational accents.'],
    '--color-border' => ['Hairline border', 'Dividers, cards and table rules.'],
    '--color-border-strong' => ['Control border', 'Form fields and secondary buttons; 3:1 against white (WCAG 1.4.11).'],
    '--color-border-subtle' => ['Subtle border', 'Quiet outlines and disabled borders.'],
    '--color-text-muted' => ['Muted text', 'Secondary text on white and light surfaces.'],
    '--color-text-subtle' => ['Subtle text', 'Placeholders and tertiary text.'],
    '--color-text-body' => ['Body text', 'Running text.'],
    '--color-text-strong' => ['Strong text', 'Headings and values.'],
    '--color-surface-muted' => ['Muted surface', 'Quiet panels and info alerts.'],
    '--color-surface-sunken' => ['Sunken surface', 'Pressed and disabled surfaces.'],
    '--color-focus' => ['Focus ring colour', 'The keyboard focus ring and the focused field border.'],
    '--color-surface' => ['Page surface', 'The base surface of pages, cards, fields and dialogs.'],
    '--color-surface-hover' => ['Surface on hover', 'A row or card under the pointer.'],
    '--color-surface-active' => ['Surface when pressed', 'A row or tab being pressed.'],
    '--color-surface-inverse' => ['Inverse surface', 'Dark surfaces: toasts, the dark button, the new badge.'],
    '--color-surface-inverse-sunken' => ['Inverse surface, sunken', 'A panel set into an inverse surface: the Google rating and the opening hours of the footer.'],
    '--color-text-inverse' => ['Text on inverse', 'Text on dark and action surfaces.'],
    '--color-scrim' => ['Scrim ink', 'The ink of the backdrop behind dialogs.'],
    '--color-readonly-bg' => ['Read-only field', 'The background of a field that can be read but not changed.'],
    '--color-action-primary' => ['Primary action', 'The primary button fill at rest.'],
    '--color-action-primary-hover' => ['Primary action on hover', 'The primary button fill under the pointer.'],
    '--color-action-primary-active' => ['Primary action pressed', 'The primary button fill while pressed.'],
    '--color-action-primary-fg' => ['Text on primary action', 'The label colour on the primary action.'],
    '--color-action-primary-subtle' => ['Primary tint', 'The pale brand surface of the discount badge.'],
    '--color-action-primary-subtle-fg' => ['Text on primary tint', 'The label colour on the pale brand surface.'],
    '--color-action-secondary-border' => ['Secondary action border', 'The outline of the secondary button.'],
    '--color-action-secondary-hover' => ['Secondary action on hover', 'The secondary button fill under the pointer.'],
    '--color-action-secondary-active' => ['Secondary action pressed', 'The secondary button fill while pressed.'],
    '--color-action-dark' => ['Dark action', 'The dark button fill at rest.'],
    '--color-action-dark-hover' => ['Dark action on hover', 'The dark button fill under the pointer and pressed.'],
    '--color-action-danger' => ['Destructive action', 'The danger button fill.'],
    '--color-action-disabled-bg' => ['Disabled action fill', 'A button that cannot be used.'],
    '--color-action-disabled-fg' => ['Disabled action text', 'The label of a button that cannot be used.'],
    '--color-action-disabled-border' => ['Disabled action border', 'The outline of a button that cannot be used.'],
    '--color-selected-bg' => ['Selected surface', 'The background of a selected option.'],
    '--color-selected-fg' => ['Selected text', 'The text of a selected tab or option.'],
    '--color-selected-indicator' => ['Selection indicator', 'The line under a selected tab and the mark of a selected option.'],
    '--color-link' => ['Link', 'A text link at rest.'],
    '--color-link-visited' => ['Visited link', 'A link already followed.'],
    '--color-link-hover' => ['Link on hover', 'A link under the pointer.'],
    '--color-link-active' => ['Link pressed', 'A link being pressed.'],
    '--color-border-hover' => ['Border on hover', 'A field or card border under the pointer.'],
    '--color-border-focus' => ['Border when focused', 'A field border while it has focus.'],
    '--color-border-error' => ['Border on error', 'A field border while it is invalid.'],
]);
$group('semantic', 'shadow', 'none', [
    '--shadow-overlay' => ['Floating layer shadow', 'The only shadow: dialogs, sheets and toasts, which float above the page.'],
]);
$group('semantic', 'number', 'none', [
    '--opacity-scrim' => ['Scrim opacity', '50%: how much of the scrim ink covers the page behind a dialog or sheet.'],
    '--opacity-scrim-strong' => ['Strong scrim opacity', '80%: the scrim behind a picture or document viewer.'],
    '--state-pressed-brightness' => ['Pressed brightness', 'The one pressed effect of a control without its own pressed colour.'],
]);
$group('semantic', 'color', 'none', [
    '--color-selected-strong-bg' => ['Strong selected fill', 'A selected choice drawn as a dark fill.'],
    '--color-selected-strong-fg' => ['Text on strong selected fill', 'The label on a dark selected fill.'],
    '--color-border-emphasis' => ['Emphasis border', 'A heavy outline that has to stand out from the control borders.'],
    '--color-mark-strong' => ['Strong mark', 'Dark fills of small marks: range thumbs, filled parts of a bar.'],
    '--color-track' => ['Progress track', 'The unfilled part of a progress bar.'],
    '--color-verified' => ['Verified mark', 'The seal of a verified buyer (ADR-0817): the dark step of the brand green, 3:1 or more on the page.'],
]);

// Text roles (spec 064): size, line height and weight of every role; type-<role> reads them.
$roles = [
    'display' => 'Home campaign heading', 'page-title' => 'Page heading', 'section-title' => 'Section, dialog and step heading',
    'card-title' => 'Card and product name', 'option-title' => 'Option card name', 'item-title' => 'Row name', 'body' => 'Interface text', 'prose' => 'Long reading text',
    'description' => 'Text under a heading', 'label' => 'Field, legend and button label', 'caption' => 'Hint, meta and help',
    'eyebrow' => 'Uppercase eyebrow', 'data' => 'Measures, codes and figures with units', 'nav-label' => 'Tab bar label',
    'price-lg' => 'Product and order total', 'price' => 'Card and line amount', 'field' => 'Typed text in a field',
];
foreach ($roles as $role => $label) {
    $group('semantic', 'dimension', 'rem', ["--type-{$role}-size" => [$label.': size', "Font size of type-{$role}; a step of the type scale."]]);
    $group('semantic', 'number', 'none', ["--type-{$role}-leading" => [$label.': line height', "Unitless line height of type-{$role}."]]);
    $group('semantic', 'fontWeight', 'none', ["--type-{$role}-weight" => [$label.': weight', "Font weight of type-{$role}."]]);
    $entries["--type-{$role}-size"]['font'] = '--font-sans';
    $entries["--type-{$role}-size"]['tracking'] = $role === 'eyebrow' ? '--tracking-mono-label' : null;
}
$group('semantic', 'dimension', 'rem', ['--type-field-size-lg' => ['Field text size from lg', 'From the desktop breakpoint a field uses the 14px body size.']]);
$group('semantic', 'number', 'none', ['--type-field-leading-lg' => ['Field line height from lg', 'Unitless line height of the desktop field text.']]);

// Space and size roles (spec 064). The third element lists the values on wider screens, as tokens-space.css states them.
$spaces = [
    'eyebrow-title' => ['Eyebrow to title', []], 'title-desc-tight' => ['Title to description, tight', []], 'title-desc' => ['Title to description', []],
    'paragraph' => ['Between paragraphs', []], 'prose-before-heading' => ['Rich text before a heading', []], 'prose-after-heading' => ['Rich text after a heading', []],
    'list-item' => ['Between list items', []], 'label' => ['Label to field', []], 'field-gap' => ['Between fields', []], 'form-section' => ['Between form groups', []],
    'stack' => ['Stack inside a block', []], 'group' => ['Heading block to content', ['64rem' => '1.5rem']], 'action' => ['Button row', []],
    'grid-gap' => ['Space between cards', ['48rem' => '1rem', '64rem' => '1.5rem']], 'card' => ['Card padding', []], 'card-compact' => ['Card padding in a two column grid', ['64rem' => '1rem']],
    'panel' => ['Side panel and boxed section padding', ['64rem' => '1.5rem']], 'hero' => ['Campaign band padding', ['64rem' => '3rem']],
    'page-header' => ['Page header vertical padding', ['64rem' => '2rem']], 'section' => ['Between page sections', ['64rem' => '3rem']],
    'gutter' => ['Page side padding', ['48rem' => '2rem']],
];
foreach ($spaces as $name => [$label, $responsive]) {
    $group('semantic', 'dimension', 'rem', ["--spacing-{$name}" => [$label, "Spacing role: gap-{$name}, p-{$name} and the like."]]);

    if ($responsive !== []) {
        $entries["--spacing-{$name}"]['responsive'] = $responsive;
    }
}
// The one space role that is a share of the width it sits in, not a length.
$group('semantic', 'dimension', '%', ['--spacing-description-after' => ['Space after a short description', 'Spacing role: mb-description-after, 2.5% of the width of the block.']]);
$group('semantic', 'dimension', 'rem', [
    '--spacing-control-lg' => ['Large control height', '48px: add to cart and complete payment.'],
    '--spacing-control-visual-sm' => ['Small control look', '32px: chips and tags, with a 44px hit area.'],
    '--spacing-select-arrow' => ['Select arrow space', 'The end padding of a select, so its text stops before the arrow.'],
    '--spacing-app-bar' => ['App bar height', 'Minimum height of the phone app bar, safe area excluded.'],
    '--spacing-tab-bar' => ['Tab bar height', 'Minimum height of the phone tab bar, safe area excluded.'],
    '--spacing-header' => ['Desktop header height', 'Minimum height of the desktop header.'],
    '--spacing-buy-bar' => ['Action bar height', 'Room kept for the one action bar above the tab bar.'],
    '--container-narrow' => ['Narrow page width', 'Forms and narrow pages.'],
    '--grid-min-sm' => ['Grid column minimum, small', '180px.'],
    '--grid-min-md' => ['Grid column minimum, medium', '240px.'],
    '--grid-min-lg' => ['Grid column minimum, large', '320px.'],
    '--grid-min-product' => ['Product card minimum', '192px: from the tablet width up, so a wide box holds the five columns of a product grid.'],
    '--viewer-width' => ['Viewer width', 'The width of a picture or document viewer.'],
    '--sidebar-width' => ['Sidebar width', 'The fixed column beside a flexible main column.'],
    '--corner-mark-size' => ['Corner mark size', 'The square of the four corner marks.'],
    '--progress-height' => ['Progress bar height', 'The default progress bar.'],
    '--progress-height-sm' => ['Progress bar height, small', 'File rows and small meters.'],
    '--progress-height-lg' => ['Progress bar height, large', 'The large progress bar.'],
]);
$group('semantic', 'dimension', 'ch', ['--container-prose' => ['Reading column', 'The width of long text.']]);
$group('semantic', 'dimension', 'dvh', ['--sheet-max-height' => ['Sheet maximum height', 'Dialogs, drawers and bottom sheets.']]);
$group('semantic', 'dimension', 'px', [
    '--consent-banner-height' => ['Cookie banner height', 'Written by the cookie banner script while the banner is open on a phone.'],
    '--tab-bar-offset' => ['Tab bar share of the bottom', 'The tab bar and safe area while the tab bar shows, else zero.'],
    '--bottom-chrome' => ['Bottom chrome', 'The height everything fixed to the bottom of a phone stands on.'],
]);
$group('semantic', 'dimension', 'em', ['--tracking-mono-label' => ['Eyebrow spacing', 'The letter spacing of uppercase eyebrows.']]);

// Component tier: one block per component, every token an alias of a semantic token.
$components = [
    'button' => [
        'primary-bg' => 'Primary button fill', 'primary-bg-hover' => 'Primary button fill on hover', 'primary-bg-active' => 'Primary button fill pressed',
        'primary-border' => 'Primary button border', 'primary-border-hover' => 'Primary button border on hover', 'primary-fg' => 'Primary button label',
        'secondary-bg' => 'Secondary button fill', 'secondary-bg-hover' => 'Secondary button fill on hover', 'secondary-bg-active' => 'Secondary button fill pressed',
        'secondary-border' => 'Secondary button border', 'secondary-fg' => 'Secondary button label',
        'dark-bg' => 'Dark button fill', 'dark-bg-hover' => 'Dark button fill on hover', 'dark-border' => 'Dark button border', 'dark-fg' => 'Dark button label',
        'danger-bg' => 'Danger button fill', 'danger-border' => 'Danger button border', 'danger-fg' => 'Danger button label',
        'disabled-bg' => 'Disabled button fill', 'disabled-border' => 'Disabled button border', 'disabled-fg' => 'Disabled button label',
    ],
    'input' => [
        'bg' => 'Field fill', 'fg' => 'Field text', 'placeholder' => 'Field placeholder', 'border' => 'Field border', 'border-hover' => 'Field border on hover',
        'border-focus' => 'Field border while focused', 'border-error' => 'Field border while invalid', 'disabled-bg' => 'Disabled field fill',
        'disabled-border' => 'Disabled field border', 'disabled-fg' => 'Disabled field text', 'readonly-bg' => 'Read-only field fill',
    ],
    'alert' => [],
    'card' => ['bg' => 'Card fill', 'border' => 'Card border', 'border-hover' => 'Card border on hover', 'fg' => 'Card text', 'heading' => 'Card heading'],
    'badge' => [
        'new-bg' => 'New badge fill', 'new-fg' => 'New badge text', 'sale-bg' => 'Sale badge fill', 'sale-fg' => 'Sale badge text',
        'discount-bg' => 'Discount badge fill', 'discount-fg' => 'Discount badge text', 'measure-bg' => 'Made-to-measure badge fill',
        'measure-border' => 'Made-to-measure badge border', 'measure-fg' => 'Made-to-measure badge text',
    ],
    'link' => ['fg' => 'Link text', 'visited' => 'Visited link text', 'hover' => 'Link text on hover', 'active' => 'Link text pressed'],
    'tab' => [
        'fg' => 'Tab label', 'fg-hover' => 'Tab label on hover', 'fg-selected' => 'Selected tab label', 'bg-active' => 'Tab fill pressed',
        'indicator' => 'Selected tab line', 'border' => 'Tab list border',
    ],
    'dialog' => ['bg' => 'Dialog fill', 'border' => 'Dialog border', 'shadow' => 'Dialog shadow', 'backdrop' => 'Dialog backdrop', 'backdrop-strong' => 'Viewer backdrop'],
    'toast' => [
        'bg' => 'Toast fill', 'border' => 'Toast border', 'fg' => 'Toast text', 'danger-bg' => 'Failure toast fill',
        'danger-border' => 'Failure toast border', 'danger-fg' => 'Failure toast text', 'shadow' => 'Toast shadow',
    ],
    'verified-mark' => ['fill' => 'Verified mark fill'],
];
foreach (['info', 'success', 'warning', 'danger'] as $tone) {
    foreach (['bg' => 'fill', 'border' => 'border', 'fg' => 'text', 'icon' => 'icon'] as $part => $label) {
        $components['alert']["{$tone}-{$part}"] = ucfirst($tone).' alert '.$label;
    }
}
foreach ($components as $component => $rows) {
    foreach ($rows as $part => $role) {
        $type = match (true) {
            $component === 'dialog' && $part === 'shadow', $component === 'toast' && $part === 'shadow' => 'shadow',
            default => 'color',
        };
        $entries["--{$component}-{$part}"] = [
            'type' => $type, 'unit' => 'none', 'tier' => 'component', 'role' => $role,
            'description' => "{$role}; reads a semantic token so the component follows the theme.", 'themes' => [],
        ];
    }
}

// High-contrast theme: the semantic tokens it changes (tokens-themes.css states the same values; the validator compares them).
$highContrast = [
    '--color-border' => 'var(--color-gray-600)',
    '--color-border-strong' => 'var(--color-gray-900)',
    '--color-border-subtle' => 'var(--color-gray-600)',
    '--color-text-muted' => 'var(--color-gray-700)',
    '--color-text-subtle' => 'var(--color-gray-700)',
    '--color-text-body' => 'var(--color-gray-900)',
    '--color-focus' => 'var(--color-gray-950)',
    '--focus-width' => '3px',
    '--color-danger' => 'var(--color-danger-800)',
    '--color-success' => 'var(--color-success-800)',
    '--color-warning' => 'var(--color-warning-800)',
    '--color-info' => 'var(--color-primary-800)',
    '--color-action-primary' => 'var(--color-primary-800)',
    '--color-action-primary-hover' => 'var(--color-primary-900)',
    '--color-action-primary-active' => 'var(--color-primary-900)',
    '--color-action-primary-subtle-fg' => 'var(--color-primary-800)',
    '--color-selected-indicator' => 'var(--color-primary-800)',
    '--color-verified' => 'var(--color-primary-900)',
    '--color-link' => 'var(--color-primary-800)',
    '--color-link-hover' => 'var(--color-primary-900)',
    '--color-link-active' => 'var(--color-gray-950)',
];

foreach (['--text-base', '--text-base--line-height'] as $name) {
    $entries[$name]['deprecated'] = 'It equals text-sm; use a type-* role or text-sm. Removed in the next major version.';
}

foreach ($highContrast as $name => $value) {
    $entries[$name]['themes']['high-contrast'] = $value;
}

return $entries;
