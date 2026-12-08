<?php

declare(strict_types=1);

// Customer emails about a package.
return [
    'handed_over' => [
        'subject' => 'Your parcel is with the carrier, :number',
        'heading' => 'Your parcel is on its way',
        'body' => 'The parcel with tracking number :tracking from order :number has been handed over to the carrier.',
    ],
    'out_for_delivery' => [
        'subject' => 'Your parcel is out for delivery, :number',
        'heading' => 'Your parcel arrives today',
        'body' => 'The parcel with tracking number :tracking from order :number is out for delivery. Please make sure someone is at the delivery address.',
    ],
    'delivered' => [
        'subject' => 'Your parcel has been delivered, :number',
        'heading' => 'Your parcel has been delivered',
        'body' => 'The parcel with tracking number :tracking from order :number has been delivered.',
    ],
    'delivery_failed' => [
        'subject' => 'Your parcel could not be delivered, :number',
        'heading' => 'Delivery was not possible',
        'body' => 'The parcel with tracking number :tracking from order :number could not be delivered. You can contact the carrier or get in touch with us.',
    ],
];
