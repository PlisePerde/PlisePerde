<?php

declare(strict_types=1);

use App\Services\Shipping\FakeShippingProvider;

return [
    /*
    | Carriers by code. The fake carrier is only used outside production; real carriers are added when their accounts exist.
    */
    'carriers' => [
        'fake' => FakeShippingProvider::class,
    ],

    /*
    | Carriers without an API, where an operator confirms delivery by hand (SPR-17). Test carriers are added only outside production.
    */
    'manual_delivery_carriers' => ['custom', 'cargo'],

    'test_carriers' => ['fake'],

    /*
    | Minutes between tracking rounds while `shipping.tracking_poll_minutes` is not set (KRG-29).
    */
    'default_poll_minutes' => 30,

    /*
    | Header that carries a carrier's tracking webhook signature; the driver verifies it (ENT-11).
    */
    'webhook_signature_header' => 'X-Signature',

    /*
    | Carrier labels are personal data: they live on a private disk and are only ever streamed after a permission check.
    */
    'label_disk' => 'local',

    'label_directory' => 'shipping-labels',
];
