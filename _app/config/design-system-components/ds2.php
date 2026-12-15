<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Registry entries of the design system 2.0 components (spec 064)
|--------------------------------------------------------------------------
|
| Same shape as the entries in config/design-system.php.
|
*/

$entry = static fn (string $category, array $anatomy, string $useWhen, string $avoidWhen, string $a11y, array $related): array => [
    'status' => 'stable',
    'since' => '2.0.0',
    'category' => $category,
    'anatomy' => $anatomy,
    'use_when' => $useWhen,
    'avoid_when' => $avoidWhen,
    'a11y' => $a11y,
    'related' => $related,
];

return [
    'title-block' => $entry('Layout', ['eyebrow', 'heading', 'description', 'content', 'actions'],
        'A heading with its eyebrow, description and actions: page, section and card openings with the same spacing everywhere.',
        'A page that needs breadcrumbs and structured data (use page-header) or a lone label of a field.',
        'level picks the heading element and role only the look, so the outline stays correct; long words break instead of overflowing.',
        ['page-header', 'section-heading', 'button']),
    'bottom-bar' => $entry('Actions', ['labelled section', 'price or status', 'actions'],
        'The one action bar at the bottom of a phone screen: buy, continue, pay.',
        'Navigation (use tab-bar), a second bar on the same screen or a message that vanishes by itself.',
        'A section named by label; it stands above the tab bar and the cookie banner, keeps the safe area and returns to the flow on very low screens, and focused content is never left under it.',
        ['tab-bar', 'sticky-cta', 'button']),
    'chip' => $entry('Actions', ['link or button', 'text', 'remove mark'],
        'A short choice, filter or tag that can be pressed, selected or removed.',
        'The state of a record (use badge) or the primary action of a page (use button).',
        'A link marks the current choice with aria-current and a button with aria-pressed; a removable chip names what it removes; it looks 32px high and takes presses on 44px.',
        ['filter-chip', 'tag', 'badge']),
    'prose' => $entry('Content', ['reading column', 'rich text'],
        'Editor-authored long text: legal pages, descriptions, articles.',
        'Interface labels and short card text.',
        'Keeps the heading order of the content, limits the line length and spaces paragraphs without extra markup; renders nothing when empty.',
        ['content-blocks', 'toc']),
    'cart-line' => $entry('Commerce', ['picture', 'name', 'measures', 'choices', 'issues', 'unit price', 'quantity', 'total', 'actions'],
        'One product line of a cart, a mini cart or an order summary.',
        'A product in a listing (use product-card) or a plain label and amount (use summary-list).',
        'Problems of the line are alerts with a link to the fix; long names wrap; the quantity control names the item.',
        ['line-picture', 'line-choices', 'quantity', 'order-summary']),
    'summary-list' => $entry('Data', ['description list', 'label', 'value', 'total row'],
        'Labels and amounts: totals, fees, discounts, key facts of an order.',
        'Tabular data with several columns (use data-table).',
        'A description list keeps every label with its value; tone is never the only cue because the value carries its sign.',
        ['order-summary', 'structured-list']),
    'order-summary' => $entry('Commerce', ['title', 'lines', 'rows', 'total', 'footer actions'],
        'The summary of an order or a cart beside the checkout and on confirmation pages; boxed false inside a column that already draws its frame.',
        'A single price (use price).',
        'A section named by its title; when it folds, the total stays visible in the summary line.',
        ['summary-list', 'cart-line']),
    'stock-alert-form' => $entry('Forms', ['intro', 'status', 'e-mail field', 'submit'],
        'Asking to be told when a sold-out product returns.',
        'A newsletter sign-up (use newsletter-signup).',
        'The field has a label, errors are linked to it, the confirmation is announced as a status and the button says it is busy while sending.',
        ['field', 'input', 'submit-button']),
];
