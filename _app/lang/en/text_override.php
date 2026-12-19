<?php

declare(strict_types=1);

// Replaced storefront texts (ADR-0334).
return [
    'title' => 'Storefront texts',
    'locale' => 'Language',
    'key' => 'Text',
    'key_hint' => 'Search with the words you see on the site. Legal texts cannot be changed here.',
    'original' => 'Default text',
    'value' => 'New text',
    'value_hint' => 'Words starting with a colon (for example :name) must stay; the site writes values in their place.',
    'updated' => 'Updated',
    'restore' => 'Back to default',
    'refusals' => [
        'placeholders' => 'The new text must hold exactly the colon words of the default text.',
        'plurals' => 'The number of forms separated by | must match the default.',
        'markup' => 'HTML tags are not allowed.',
        'unknown' => 'This text cannot be replaced.',
    ],
    'areas' => [
        'blog' => 'Blog',
        'catalogue' => 'Fabric Catalogues',
        'checkout_flow' => 'Checkout flow',
        'contact_form' => 'Contact form',
        'contact_page' => 'Contact page',
        'errors' => 'Error pages',
        'gallery' => 'Gallery',
        'listing' => 'Product list',
        'measure_guarantee' => 'Measuring guarantee',
        'product_extras' => 'Product extras',
        'product_page' => 'Product page',
        'samples' => 'Samples',
        'saved' => 'Saved items',
        'search_results' => 'Search results',
        'store' => 'Shop',
        'storefront_states' => 'Status messages',
        'wizard' => 'Measuring wizard',
        'wizard_details' => 'Wizard details',
        'mail' => 'E-mail',
        'automation_mail' => 'Automated e-mail',
        'notice_mail' => 'Notice e-mail',
        'review_mail' => 'Review e-mail',
    ],
];
