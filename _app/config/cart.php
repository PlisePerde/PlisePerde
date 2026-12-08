<?php

declare(strict_types=1);

return [
    /** Cookie that carries the guest cart token; only the token's hash is stored (SCO-02). */
    'cookie' => 'cart_token',

    /** Lifetime of the cookie in minutes (60 × 24 × 30 days); the cart itself expires by cart.guest_ttl_days. */
    'cookie_minutes' => 43200,
];
