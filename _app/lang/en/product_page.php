<?php

declare(strict_types=1);

return [
    'badge' => ['made_to_measure' => 'Made to Measure', 'made_to_measure_hint' => 'Made to the size of your window; made-to-measure products are excluded from the right of withdrawal.', 'new' => 'New'],
    'sku' => 'SKU',
    'tabs' => [
        'label' => 'Product Information',
        'description' => 'Description',
        'specs' => 'Specifications',
        'description_heading' => 'About the :name',
        'specs_heading' => ':name Specifications',
        'reviews' => 'Reviews',
        'questions' => 'Questions',
    ],
    'shell' => [
        'open_menu' => 'Open Menu',
        'menu' => 'Menu',
        'whatsapp' => 'Message Us on WhatsApp',
    ],
    'warranty' => [
        'title' => 'Warranty',
        'months' => '{1} :count month|[2,*] :count months',
        'unit' => '{1} month|[2,*] months',
        'components' => ['motor' => 'Motor', 'mechanism' => 'Mechanism', 'fabric' => 'Fabric', 'profile' => 'Profile'],
    ],
    // The short names the page prints for two of the facts; the long names above stay in the mirrors and the panel.
    'facts_short' => [
        'hs_code' => 'HS',
        'gtin' => 'GTIN',
        'mpn' => 'MPN',
    ],
    'facts' => [
        'origin' => 'Origin',
        'material' => 'Material',
        'availability' => 'Stock',
        'warranty' => 'Warranty',
        'weight' => 'Package Weight',
        'package' => 'Package Size',
        'hs_code' => 'HS Code',
        'tags' => 'Tags',
        'at_size' => '(at :size)',
        'gtin' => 'Barcode Number (GTIN/EAN)',
        'mpn' => 'Manufacturer Part Number (MPN)',
        'in_stock' => 'In Stock',
        'low_stock' => 'Low Stock',
        'out_of_stock' => 'Out of Stock',
        'rating' => ':average (:count reviews)',
        'rating_count' => '(:count reviews)',
        'rating_photos' => 'Reviews with photos available',
        'rating_label' => 'Customer Rating',
    ],
    'dispatch' => [
        'text' => 'If you order today, it is handed to the carrier on :date.',
        'load' => 'Production load: :state',
        'states' => ['low' => 'Low', 'busy' => 'High', 'overloaded' => 'Very high; delays are possible'],
    ],
];
