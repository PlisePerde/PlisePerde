<?php

declare(strict_types=1);

// The fabric sample page.
return [
    'title' => 'Fabric Samples',
    'intro' => 'See the color and texture in your own light.',
    'cta' => 'Order a sample',
    'free' => 'Samples are free.',
    'fee' => 'Sample fee: :amount',
    'colour' => 'Color',
    'search' => 'Search fabrics',
    'all' => 'All',
    'no_match' => 'No fabric matches these filters.',
    'empty' => 'Samples are not sent at the moment.',
    'to_cart' => 'Go to cart',
    'too_many' => 'Too many requests. Please try again shortly.',
    'max' => 'Up to :count samples per order',
    'in_cart' => 'In Cart',
    'chosen' => '{1} 1 of :max samples chosen|[2,*] :count of :max samples chosen',
    'chosen_open' => '{1} 1 sample chosen|[2,*] :count samples chosen',
    'limit_reached' => 'Sample limit reached.',
    'locked' => 'Limit Reached',
    'clear' => 'Clear Filters',
    'tray' => 'Chosen Samples',
    'series' => 'Series',
    'set_count' => '{1} 1 fabric|[2,*] :count fabrics',
    'picker_label' => 'Choose Your Fabrics',
    'picker_status' => 'Chosen: :chosen · Still allowed: :left',
    'picker_none' => 'Choose at least one fabric to add it to the cart.',
    'picker_added' => '{1} 1 sample added to the cart.|[2,*] :count samples added to the cart.',
    // Structured data of a sample set (ADR-0834).
    'schema' => [
        'unit' => 'samples',
        'free' => 'Free',
        'fabric_count' => 'Fabrics in the set',
        'max_per_order' => 'Maximum samples per order',
        'fee' => 'Sample price',
        'shipping' => 'Sample shipping',
    ],
];
