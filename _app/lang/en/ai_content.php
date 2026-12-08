<?php

declare(strict_types=1);

/*
| AI content screen.
*/

return [
    'title' => 'AI Content',
    'fields' => [
        'type' => 'Content type',
        'locale' => 'Language',
        'target' => 'Target record',
        'topic' => 'Topic (becomes the title)',
        'instruction' => 'Instruction',
        'instruction_help' => 'Do not write customer names, email, phone or order details; they are never sent and the request is refused.',
    ],
    'types' => [
        'product_description' => 'Product description',
        'category_text' => 'Category text',
        'faq' => 'FAQ (draft page)',
        'guide' => 'Guide (draft page)',
        'blog_draft' => 'Blog post (draft)',
        'legal_draft' => 'Legal text (draft version)',
        'alt_text' => 'Image alt text',
    ],
    'generate' => 'Generate',
    'apply' => 'Apply',
    'apply_confirm' => 'The text is always saved as a draft; it appears in the store only after it is reviewed and approved.',
    'preview' => 'Preview',
    'preview_help' => 'You can edit the text. Nothing changes until you press Apply.',
    'facts_heading' => 'Catalog values',
    'conflicts_heading' => 'Statements that contradict the catalog (Apply stays off until fixed)',
    'notes_heading' => 'Values that could not be checked against the catalog',
    'kinds' => [
        'price' => 'A price must not be written',
        'max_size' => 'Maximum size does not match the catalog',
        'min_size' => 'Minimum size does not match the catalog',
        'size' => 'Size value',
        'duration' => 'Duration not found in the catalog',
        'writing' => 'Writing check',
        'truncated' => 'Answer cut at the length limit',
    ],
    'legal_warning' => 'It cannot be published without legal approval.',
    'not_configured' => 'The AI provider is not set up. Enter the provider, model and key in the integration settings.',
    'generated' => 'Text generated. Check the preview.',
    'applied_in_place' => 'Draft saved. It replaces the description once you approve it on the language tab of the product or category form.',
    'applied_draft' => 'Draft created. Review it before publishing.',
    'errors' => [
        'limit_reached' => 'You have reached your generation limit; try again later.',
        'already_running' => 'One of your generations is still running; wait for it to finish.',
        'not_configured' => 'The AI provider is not set up.',
        'personal_data' => 'The instruction contains personal data; nothing was sent.',
        'provider_failed' => 'The AI provider could not be reached.',
        'empty_answer' => 'The provider returned an empty answer.',
        'target_missing' => 'The target record was not found.',
        'translation_missing' => 'No record in this language; enter the name first.',
        'conflict' => 'The text contradicts the catalog; fix it.',
        'already_applied' => 'This generation was already applied.',
        'topic_required' => 'A topic is required.',
        'forbidden' => 'You may not write to this target.',
    ],
];
