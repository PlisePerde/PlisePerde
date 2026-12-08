<?php

declare(strict_types=1);

return [
    'late_delivery' => [
        'title' => 'Consent to Later Delivery',
        'consent' => 'The expected delivery date (:date) is later than the maximum delivery period of :days days. I separately agree to receive my order on that date.',
        'required' => 'The expected delivery date is later than the maximum delivery period. To continue, please agree to that date separately.',
    ],
    'service_early_start' => [
        'title' => 'Early Start of the Service',
        'consent' => 'I expressly ask for the measuring and installation service to start before the withdrawal period ends. If I withdraw, I accept that I pay for the part of the service already performed.',
    ],
    'import_charges' => [
        'customer' => 'For deliveries abroad, customs duties, import taxes and clearance fees that your country may charge are not included in the total shown; if they are charged, you pay them.',
        'seller' => 'For deliveries abroad, the seller pays any customs duties, import taxes and clearance fees your country may charge; you will not be asked for an extra amount.',
    ],
    'proof' => [
        'reference' => 'Carrier and tracking number',
        'hint' => 'If you have already sent the item, tell us here; a withdrawal can then be refunded without waiting for the parcel to reach us.',
        'send' => 'Send proof of shipment',
        'saved' => 'Your shipment details have been saved.',
        'recorded' => 'Shipment you reported: :reference',
    ],
];
