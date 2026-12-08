<?php

declare(strict_types=1);

/*
| The product wizard's own words.
*/
return [
    'variant' => 'Option',
    'noscript' => 'Your browser needs JavaScript to configure a made-to-measure product.',
    'network' => 'We could not reach the shop, so the price was not updated. Trying again.',
    'edit_notice' => 'You are editing a line of your cart. Saving replaces the old line with the new one.',
    'edit_gone' => 'The line you wanted to edit is not in your cart.',
    'update_line' => 'Update line',
    'line_updated' => 'The cart line has been updated.',
    'product_gone' => 'This product is no longer on sale.',
    'fabric_gone' => 'The fabric you chose is no longer on sale.',
    'choice_gone' => 'One of the choices in this link is no longer offered.',
    'guide_open' => 'How do I measure?',
    'sold_out' => 'Sold out',
    'invalid_number' => 'Enter a valid length (for example 120 or 120.5).',
    'length_range' => 'This length must be between :min and :max :unit.',
    'area_limit' => 'With these choices the area can be at most :area m².',
    'value_limits' => 'Size for :option: width :min_width–:max_width cm, height :min_height–:max_height cm.',
    'percent_on' => '+:percent%',
    'percent_off' => '−:percent%',
    'size_value' => ':width × :height cm',
    'not_chosen' => 'Not chosen',
    'reason' => [
        'excludes' => 'Cannot be combined with :other.',
        'requires' => 'Not available with :other.',
        'dimension_min' => ['width' => ':option needs a width of at least :value.', 'height' => ':option needs a height of at least :value.', 'area' => ':option needs an area of at least :value.'],
        'dimension_max' => ['width' => ':option is made up to :value wide.', 'height' => ':option is made up to :value high.', 'area' => ':option is made up to an area of :value.'],
    ],
    'detail' => [
        'title' => 'Price details',
        'base' => 'Base price',
        'option' => 'Option surcharge',
        'dealer_discount' => 'Dealer discount',
        'campaign' => 'Campaign discount',
        'retail_price' => 'List price',
    ],
];
