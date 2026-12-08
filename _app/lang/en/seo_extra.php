<?php

declare(strict_types=1);

return [
    'api' => [
        'title' => 'Merchant API',
        'summary' => 'Last handoff :time — :sent sent, :removed removed, :failed failed',
        'errors' => 'Failed products',
    ],
    'og_media' => 'Share image (Open Graph)',
    'og_media_hint' => 'Pick an image from the media library; when empty the shared default image is used.',
    'schema_override' => 'JSON-LD fragment (advanced)',
    'schema_override_hint' => 'One schema.org object added to the structured data graph of the page. "@type" is required; do not write "@context".',
    'canonical_invalid' => 'The canonical address must be a valid URL starting with http:// or https://.',
    'schema_errors' => [
        'too_long' => 'The JSON-LD fragment is too long.',
        'invalid_json' => 'This is not valid JSON.',
        'not_an_object' => 'The fragment must be a single JSON object.',
        'type_not_allowed' => 'This "@type" is not allowed (allowed: Product, CollectionPage, BlogPosting, WebPage, FAQPage, ContactPage).',
        'missing_type' => 'The "@type" field is required.',
        'context_not_allowed' => 'Do not write "@context"; the page adds its own.',
    ],
    'signal_conflict' => 'Warning: these signals are on while all bots they apply to are switched off: :signals',
    'google_category' => 'Google product category',
    'google_category_hint' => 'The Google product taxonomy entry for Merchant Center; when empty the parent category is used.',
    'states' => [
        'ready' => 'Ready',
        'not_generated' => 'Not generated yet',
        'zone_inactive' => 'Zone is off',
        'currency_mismatch' => 'The currency of the zone does not match the feed',
    ],
];
