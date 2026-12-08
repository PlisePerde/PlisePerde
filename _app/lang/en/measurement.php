<?php

declare(strict_types=1);

return [
    'errors' => [
        'points_incomplete' => 'Enter all three values of a side for a three point measurement.',
        'points_disagree' => 'The measured width must be the narrowest of the three and the height the longest.',
        'not_measurement_visit' => 'Measurements can only be entered for a measurement visit.',
        'not_in_progress' => 'The visit must be in progress before measurements can be entered.',
        'size_missing' => 'A width and a height are required for every line.',
        'unknown_line' => 'This line is not a made-to-measure line of the order.',
        'out_of_limits' => 'The team\'s measurements are outside the product\'s size limits and cannot be saved.',
        'cannot_reprice' => 'This line could not be priced again (its cart source is missing).',
        'production_started' => 'Production of this line has started, so its measurements cannot change.',
        'stock_missing' => 'The material needed for the new measurements is not in stock.',
    ],
    'mail' => [
        'subject' => 'The measurements of your order :number were updated',
        'heading' => 'Your measurements were updated',
        'body' => 'For your order :number we used the measurements our team took on site. The updated measurements are listed below.',
        'up' => 'The total of your order has increased by :amount. Our team will contact you about paying the difference.',
        'down' => 'The total of your order has decreased by :amount. Our team will contact you about refunding the difference.',
        'same' => 'The total of your order did not change.',
    ],
    'task' => [
        'three_points' => 'Three point measurement (optional)',
        'three_points_hint' => 'Once all three are typed, the width takes the narrowest and the height the longest value.',
        'points' => ['wt' => 'Width top', 'wm' => 'Width middle', 'wb' => 'Width bottom', 'hl' => 'Height left', 'hc' => 'Height center', 'hr' => 'Height right'],
        'action' => 'Enter measurements',
        'customer_size' => 'Measurements given by the customer: :width × :height mm',
        'width' => 'Measured width',
        'height' => 'Measured height',
    ],
];
