<?php

declare(strict_types=1);

return [
    'shipping_service' => 'Standard shipping',
    'quick_filters' => 'Quick filters',
    'params' => [
        'features' => 'feature',
        'color' => 'color', 'light' => 'light', 'mechanism' => 'mechanism', 'fabric' => 'fabric', 'mounting' => 'mounting',
        'min' => 'min', 'max' => 'max', 'stock' => 'in-stock', 'sale' => 'on-sale', 'rating' => 'rating',
        'width' => 'width', 'height' => 'height', 'sort' => 'sort', 'page' => 'page',
    ],
    'sort_values' => [
        'recommended' => 'recommended', 'best_selling' => 'best-selling', 'newest' => 'newest',
        'price_asc' => 'price-asc', 'price_desc' => 'price-desc', 'rating' => 'rating',
    ],
    'light_values' => ['sheer' => 'sheer', 'semi_blackout' => 'semi-blackout', 'blackout' => 'blackout'],
    'light_labels' => ['sheer' => 'Sheer', 'semi_blackout' => 'Light filtering', 'blackout' => 'Blackout'],
    'groups' => [
        'features' => 'Features',
        'color' => 'Color', 'light' => 'Light transmission', 'mechanism' => 'Mechanism', 'fabric' => 'Fabric', 'mounting' => 'Mounting type',
        'price' => 'Price (:currency)', 'availability' => 'Availability and promotions', 'rating' => 'Rating', 'size' => 'Fits my measurements',
    ],
    'sorts' => [
        'recommended' => 'Recommended', 'best_selling' => 'Best selling', 'newest' => 'Newest',
        'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'rating' => 'Rating',
    ],
    'in_stock' => 'In stock only',
    'on_sale' => 'On sale',
    'rating_from' => '{1} :stars star and up|[0,*] :stars stars and up',
    'width_cm' => 'Width (cm)',
    'height_cm' => 'Height (cm)',
    'clear_all' => 'Clear All',
    'show_results' => '{1} Apply Filters (:count product)|[0,*] Apply Filters (:count products)',
    'filter_button' => 'Filter (:count)',
    'previous' => 'Show Previous Products',
    'no_results' => 'No products match these filters.',
    'loaded_more' => '{1} :count more product loaded.|[0,*] :count more products loaded.',
    'price_chip' => ':min – :max',
    'range_error' => 'Each measurement must be a number between :min and :max cm.',
    'range' => ':from–:to of :total products',
    'remove_last' => 'Remove last filter: :label',
    'update_failed' => 'The list could not be updated. Check your connection and try again.',
    'sort_button' => 'Sort',
    'view_grid' => 'Grid view',
    'view_list' => 'List view',
    'columns_label' => 'Products per row',
    'columns_choice' => '{1} :count product per row|[2,*] :count products per row',
    'view_label' => 'View',
    'other_categories' => 'Other categories',
];
