<?php

declare(strict_types=1);

/*
 * The foreground / background pairs the storefront really draws (design-system.md DS-32). ContrastChecker resolves each token in the
 * default and the high-contrast theme and tests the ratio against its kind: `text` 4.5:1 (7:1 in high contrast), `large` 3:1
 * (4.5:1 in high contrast), `ui` 3:1 in both (WCAG 1.4.11: borders of controls, focus ring, selection mark).
 *
 * @return list<array{name: string, fg: string, bg: string, kind: string, used_by: string}>
 */
return [
    ['name' => 'Body text on page', 'fg' => '--color-text-body', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'Running text, cards'],
    ['name' => 'Strong text on page', 'fg' => '--color-text-strong', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'Headings, values, field text'],
    ['name' => 'Muted text on page', 'fg' => '--color-text-muted', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'Secondary text, inactive tab labels'],
    ['name' => 'Muted text on muted surface', 'fg' => '--color-text-muted', 'bg' => '--color-surface-muted', 'kind' => 'text', 'used_by' => 'Panels, blueprint areas'],
    ['name' => 'Muted text on sunken surface', 'fg' => '--color-text-muted', 'bg' => '--color-surface-sunken', 'kind' => 'text', 'used_by' => 'Disabled controls, pressed rows'],
    ['name' => 'Subtle text on page', 'fg' => '--color-text-subtle', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'Stock codes, tertiary notes (only on the page and the muted surface)'],
    ['name' => 'Subtle text on muted surface', 'fg' => '--color-text-subtle', 'bg' => '--color-surface-muted', 'kind' => 'text', 'used_by' => 'Pressed product cards, panels'],
    ['name' => 'Body text on muted surface', 'fg' => '--color-text-body', 'bg' => '--color-surface-muted', 'kind' => 'text', 'used_by' => 'Panels and quiet bands'],
    ['name' => 'Body text on sunken surface', 'fg' => '--color-text-body', 'bg' => '--color-surface-sunken', 'kind' => 'text', 'used_by' => 'Pressed rows, image backgrounds'],
    ['name' => 'Strong text on sunken surface', 'fg' => '--color-text-strong', 'bg' => '--color-surface-sunken', 'kind' => 'text', 'used_by' => 'Suggestions, selected tree rows'],
    ['name' => 'Strong text on selected surface', 'fg' => '--color-selected-fg', 'bg' => '--color-selected-bg', 'kind' => 'text', 'used_by' => 'Selected chips and options'],
    ['name' => 'Text on strong selected fill', 'fg' => '--color-selected-strong-fg', 'bg' => '--color-selected-strong-bg', 'kind' => 'text', 'used_by' => 'Dark selected choices'],
    ['name' => 'Text on inverse surface', 'fg' => '--color-text-inverse', 'bg' => '--color-surface-inverse', 'kind' => 'text', 'used_by' => 'Dark bands, ghost-inverse button'],
    ['name' => 'Primary label on action tint', 'fg' => '--color-action-primary', 'bg' => '--color-surface-sunken', 'kind' => 'large', 'used_by' => 'The current tab while pressed'],
    ['name' => 'Success text on page', 'fg' => '--color-success', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'Success notes'],
    ['name' => 'Warning text on page', 'fg' => '--color-warning', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'Warning notes'],
    ['name' => 'Emphasis border on page', 'fg' => '--color-border-emphasis', 'bg' => '--color-surface', 'kind' => 'ui', 'used_by' => 'Heavy outlines'],
    ['name' => 'Strong mark on track', 'fg' => '--color-mark-strong', 'bg' => '--color-track', 'kind' => 'ui', 'used_by' => 'Filled part of dark bars and ranges'],
    ['name' => 'Action fill on track', 'fg' => '--color-action-primary', 'bg' => '--color-track', 'kind' => 'ui', 'used_by' => 'Filled part of the progress bar'],
    ['name' => 'Selection line on selected surface', 'fg' => '--color-selected-indicator', 'bg' => '--color-selected-bg', 'kind' => 'ui', 'used_by' => 'Edge of a selected chip'],
    ['name' => 'Strong mark on sunken surface', 'fg' => '--color-mark-strong', 'bg' => '--color-surface-sunken', 'kind' => 'ui', 'used_by' => 'Filled part of the rating bar'],
    ['name' => 'Inverse mark on inverse sunken surface', 'fg' => '--color-text-inverse', 'bg' => '--color-surface-inverse-sunken', 'kind' => 'ui', 'used_by' => 'Rating bar of a chosen star filter'],
    ['name' => 'Verified mark on page', 'fg' => '--color-verified', 'bg' => '--color-surface', 'kind' => 'ui', 'used_by' => 'Verified buyer seal (ADR-0817)'],
    ['name' => 'Placeholder on field', 'fg' => '--input-placeholder', 'bg' => '--input-bg', 'kind' => 'text', 'used_by' => 'Placeholder text in fields'],
    ['name' => 'Field text on field', 'fg' => '--input-fg', 'bg' => '--input-bg', 'kind' => 'text', 'used_by' => 'Typed text in fields'],
    ['name' => 'Primary button label', 'fg' => '--button-primary-fg', 'bg' => '--button-primary-bg', 'kind' => 'text', 'used_by' => 'Primary button at rest'],
    ['name' => 'Primary button label on hover', 'fg' => '--button-primary-fg', 'bg' => '--button-primary-bg-hover', 'kind' => 'text', 'used_by' => 'Primary button hover and pressed'],
    ['name' => 'Secondary button label on hover', 'fg' => '--button-secondary-fg', 'bg' => '--button-secondary-bg-hover', 'kind' => 'text', 'used_by' => 'Secondary button hover'],
    ['name' => 'Dark button label', 'fg' => '--button-dark-fg', 'bg' => '--button-dark-bg', 'kind' => 'text', 'used_by' => 'Dark button'],
    ['name' => 'Danger button label', 'fg' => '--button-danger-fg', 'bg' => '--button-danger-bg', 'kind' => 'text', 'used_by' => 'Danger button, sale badge'],
    ['name' => 'Toast text', 'fg' => '--toast-fg', 'bg' => '--toast-bg', 'kind' => 'text', 'used_by' => 'Toast, new badge'],
    ['name' => 'Failure toast text', 'fg' => '--toast-danger-fg', 'bg' => '--toast-danger-bg', 'kind' => 'text', 'used_by' => 'Failure toast, danger alert'],
    ['name' => 'Info alert text', 'fg' => '--alert-info-fg', 'bg' => '--alert-info-bg', 'kind' => 'text', 'used_by' => 'Information alert'],
    ['name' => 'Success alert text', 'fg' => '--alert-success-fg', 'bg' => '--alert-success-bg', 'kind' => 'text', 'used_by' => 'Success alert'],
    ['name' => 'Warning alert text', 'fg' => '--alert-warning-fg', 'bg' => '--alert-warning-bg', 'kind' => 'text', 'used_by' => 'Warning alert'],
    ['name' => 'Danger alert text', 'fg' => '--alert-danger-fg', 'bg' => '--alert-danger-bg', 'kind' => 'text', 'used_by' => 'Danger alert, error text'],
    ['name' => 'Link on page', 'fg' => '--link-fg', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'Text links'],
    ['name' => 'Visited link on page', 'fg' => '--link-visited', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'Followed links in rich text'],
    ['name' => 'Link on hover', 'fg' => '--link-hover', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'Text links under the pointer'],
    ['name' => 'Discount badge text', 'fg' => '--badge-discount-fg', 'bg' => '--badge-discount-bg', 'kind' => 'text', 'used_by' => 'Cart discount badge'],
    ['name' => 'Made-to-measure badge text', 'fg' => '--badge-measure-fg', 'bg' => '--badge-measure-bg', 'kind' => 'text', 'used_by' => 'Made-to-measure badge'],
    ['name' => 'Selected tab label', 'fg' => '--tab-fg-selected', 'bg' => '--color-surface', 'kind' => 'text', 'used_by' => 'The open tab'],
    ['name' => 'Field border', 'fg' => '--input-border', 'bg' => '--color-surface', 'kind' => 'ui', 'used_by' => 'Edge of every field and secondary button'],
    ['name' => 'Error border', 'fg' => '--input-border-error', 'bg' => '--color-surface', 'kind' => 'ui', 'used_by' => 'Edge of an invalid field'],
    ['name' => 'Focus ring on page', 'fg' => '--color-focus', 'bg' => '--color-surface', 'kind' => 'ui', 'used_by' => 'Keyboard focus ring'],
    ['name' => 'Selection line on page', 'fg' => '--tab-indicator', 'bg' => '--color-surface', 'kind' => 'ui', 'used_by' => 'Line under the open tab'],
    ['name' => 'Primary button edge on page', 'fg' => '--button-primary-border', 'bg' => '--color-surface', 'kind' => 'ui', 'used_by' => 'Edge of the primary button'],
];
