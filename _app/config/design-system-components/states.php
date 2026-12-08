<?php

declare(strict_types=1);

return [
    'state-panel' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Feedback',
        'anatomy' => ['icon', 'title', 'message', 'slot', 'primary action', 'secondary action', 'retry button'],
        'use_when' => 'A region or a whole page has nothing to show or cannot be shown: empty, no results, error, offline, maintenance, forbidden, session expired, not found, partial failure, rate limited.',
        'avoid_when' => 'A short message beside a form or a field (use alert) or a single failed part inside a page that otherwise works (use retry-block).',
        'a11y' => 'Failures that appear after load use role=alert, polite changes role=status and lasting page states such as not found are plain content; the title is a real heading whose level is set with level; the retry button is busy through aria-busy and never relies on colour or icon alone.',
        'related' => ['empty-state', 'empty-results', 'alert', 'retry-block'],
    ],
    'image-fallback' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['wrapper', 'image slot', 'placeholder', 'icon', 'alternative text', 'reload button'],
        'use_when' => 'A picture can fail to load (product photo, gallery, user content) and the layout must keep its size and tell the visitor what is missing.',
        'avoid_when' => 'Decorative pictures with an empty alt text or pictures that are always inline data, where there is nothing to say or retry.',
        'a11y' => 'The placeholder repeats the alternative text as visible text and offers a native button to reload; the swap is driven by the image error event so no focus is lost; without JavaScript the browser keeps its own broken image handling.',
        'related' => ['responsive-image', 'skeleton', 'retry-block'],
    ],
    'retry-block' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Feedback',
        'anatomy' => ['icon', 'message', 'retry button', 'report link'],
        'use_when' => 'One lazy part of a page (reviews, related products) fails to load and can be tried again without leaving the page.',
        'avoid_when' => 'The whole page failed (use state-panel) or a form field has an error (use error-summary and field errors).',
        'a11y' => 'It is a single role=alert so the failure is announced once; the retry button is a native button with wire:click or Alpine handlers, shows aria-busy while retrying and the report link is a plain link with a visible label.',
        'related' => ['state-panel', 'async-region', 'alert'],
    ],
    'async-region' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Feedback',
        'anatomy' => ['live region', 'placeholder slot', 'content slot', 'retry block'],
        'use_when' => 'A part of a page loads after the first paint (Livewire lazy component or wire:init) and needs a loading, ready and failed state.',
        'avoid_when' => 'Content that is always part of the first response, or a loading state of a single button (use inline-loading).',
        'a11y' => 'The region is aria-live polite and aria-busy while loading, announces a hidden loading label through role=status, keeps the placeholder aria-hidden and turns a failure into a retry block with role=alert.',
        'related' => ['skeleton', 'retry-block', 'inline-loading', 'state-panel'],
    ],
];
