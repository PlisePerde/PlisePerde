<?php

declare(strict_types=1);

return [
    'max_subtotal' => 'Maximum cart amount (:currency, excl. VAT)',
    'max_quantity' => 'Maximum quantity',
    'min_area_m2' => 'Minimum total area (m²)',
    'max_area_m2' => 'Maximum total area (m²)',
    'targets' => 'Applies to products (empty means all products)',
    'add_target' => 'Add target',
    'target_kind' => 'Target type',
    'target_kinds' => ['product' => 'Product', 'category' => 'Category', 'variant' => 'Variant', 'brand' => 'Brand', 'tag' => 'Tag'],
    'brand' => 'Brand',
    'tag' => 'Tag',
    'product' => 'Product',
    'category' => 'Category',
    'variant' => 'Variant (SKU)',
    'excluded' => 'Exclude',
    'eligibilities' => 'Who can use it (empty means everyone)',
    'add_eligibility' => 'Add condition',
    'eligibility_kind' => 'Condition type',
    'eligibility_kinds' => ['zone' => 'Zone', 'customer_group' => 'Customer group', 'segment' => 'Segment', 'user' => 'Specific customer', 'channel' => 'Channel'],
    'zone' => 'Zone',
    'customer_group' => 'Customer group',
    'segment' => 'Segment',
    'user' => 'Customer (email)',
    'channel' => 'Channel',
    'channels' => ['storefront' => 'Website', 'b2b' => 'Dealer'],
    'tier_basis' => 'Tier measure',
    'tier_bases' => ['quantity' => 'Quantity', 'amount' => 'Amount'],
    'tier_amount' => 'Minimum amount (:currency, excl. VAT)',
];
