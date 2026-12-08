<?php

declare(strict_types=1);

return [
    /** Query parameter of the shared coupon link (`/{slug}/?kupon=CODE`, KMP-34); the same name in every language until Q-37 changes it. */
    'link_parameter' => 'kupon',

    /** Session key that carries a code from the shared link to the checkout form. */
    'link_session_key' => 'coupon_link_code',

    /** Redirect that strips the parameter from the shared link; temporary because campaigns end (ADR 0161, Q-104). */
    'link_redirect_status' => 302,

    /** Shape of a coupon code after normalisation: ASCII A-Z, 0-9 and "-" (KMP-31). The one source: services check it, the admin forms add the "i" flag because staff may type lower case. */
    'code_pattern' => '/^[A-Z0-9-]{3,64}$/',

    /** Bulk generation (KMP-30): the random part avoids 0, O, 1 and I; the prefix starts with a letter or digit so a spreadsheet never reads a code as a formula. */
    'batch' => [
        'alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789',
        'random_length' => 8,
        'prefix_pattern' => '/^[A-Z0-9][A-Z0-9-]{0,31}$/',
        'max_quantity' => 1000,
    ],
];
