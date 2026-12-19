<?php

declare(strict_types=1);

/** The About page (ADR-0854): the words around the facts that App\Services\Store\AboutSheet reads from the settings and the catalogue. */
return [
    'statement' => 'Every window is different. So is every blind.',
    'lead' => 'The price on screen before you order, the fabric in your hand before you decide.',
    'years' => ':count years of made-to-measure work',
    'figures' => [
        'models' => 'Pleated Blind Models',
        'colours' => 'Fabric Colours',
        'provinces' => 'Provinces Served at the Door',
        'reviews' => 'Customer Reviews',
    ],
    'sheet' => [
        'brand' => 'Brand',
        'company' => 'Company Name',
        'founded' => 'Founded',
        'address' => 'Store Address',
        'phone' => 'Telephone',
        'email' => 'E-mail',
        'author' => 'Guide Author',
    ],
    'promises' => [
        'measure' => ['title' => 'Measuring Responsibility', 'text' => 'How to measure and who is responsible for the measurements is written down.'],
        'delivery' => ['title' => 'Delivery Terms', 'text' => 'Production time and shipping terms can be read in advance. If the workshop has room, an order confirmed before {order_cutoff} joins that day\'s plan.'],
        'return' => ['title' => 'Returns and Withdrawal', 'text' => 'The limit of the right of withdrawal for made-to-measure goods and the way to return are stated plainly.'],
        'warranty' => ['title' => 'Warranty', 'text' => 'The warranty scope and the steps to claim are explained in a separate text.'],
        'privacy' => ['title' => 'Personal Data', 'text' => 'Why and how your data is processed is written in the privacy notice.'],
        'seller' => ['title' => 'Seller Details', 'text' => 'The seller\'s name and contact details are published openly.'],
    ],
    'figures_title' => 'Plise Perde in Figures',
    'sheet_title' => 'Company Details',
    'steps_title' => 'From Measure to Window',
    'steps_intro' => 'Three steps, one point of contact: measure, fabric, mounting.',
    'promises_title' => 'Assurance and Transparency',
    'promises_intro' => 'The written text behind every promise can be opened before you order.',
    'visit_title' => 'Visit the Store',
    'visit_text' => 'See the fabrics in person and talk your measurements through.',
    'visit_appointment' => 'Book an Appointment',
    'visit_whatsapp' => 'Write on WhatsApp',
    'visit_directions' => 'Get Directions',
    'visit_hours' => 'Opening Hours',
    'visit_address' => 'Address',
];
