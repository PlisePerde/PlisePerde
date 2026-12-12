<?php

declare(strict_types=1);

return [
    'title' => 'Colors',
    'fields' => [
        'name' => 'Color name',
        'code' => 'Code',
        'hex' => 'Color value',
        'family' => 'Color family',
        'family_hint' => 'The color filter of a category page narrows by this family.',
        'active' => 'Active',
        'used' => 'Products',
        'colours' => 'Colors',
        'colours_hint' => 'Optional. The first color is the main one. Left empty, no color is shown anywhere.',
        'series' => 'Color series',
        'series_hint' => 'Add the product to the series of its other colors so that search engines see one product family.',
    ],
    'series' => [
        'title' => 'Color series',
        'name' => 'Series name',
        'name_hint' => 'The general product name without a color. Without a name in a language the series is not declared there.',
        'description' => 'Series description',
        'members' => 'Series members',
        'products' => 'Products',
        'products_hint' => 'A product belongs to at most one series. Each member needs its own color, different from the others.',
        'count' => 'Members',
        'taken' => 'One of the chosen products is in another color series.',
    ],
    'product' => [
        'colour' => 'Fabric Color',
        'material' => 'Material',
        'material_hint' => 'Write only the real material. Left empty, nothing is shown anywhere.',
        'gtin' => 'Barcode (GTIN)',
        'gtin_hint' => 'Write it only if the product has a real barcode: 8, 12, 13 or 14 digits.',
        'mpn' => 'Manufacturer part number (MPN)',
        'mpn_hint' => 'Write only the real part number given by the manufacturer, not the shop stock code.',
        'shipping_fee_unit' => 'Shipping (1 item): :amount',
        'shipping_free_unit' => 'This product ships free.',
        'shipping_fee' => 'Shipping (:size, 1 item): :amount',
        'shipping_free' => 'This product ships free in the size :size.',
    ],
];
