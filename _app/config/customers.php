<?php

declare(strict_types=1);

return [
    /*
     * Upper bound of saved addresses per member (SCU-01, ADR 0150): keeps one account from filling the table. A member at the
     * limit deletes an address before adding another.
     */
    'max_addresses' => 20,

    /*
     * How an address abroad is written, per country (MUS-76): the postal code shape, whether the state or region is required and
     * whether the postal code is written before the city. Countries not listed use `default`.
     */
    'address_formats' => [
        'default' => ['postal_code' => '/^[A-Za-z0-9][A-Za-z0-9 \-]{1,14}$/D', 'region_required' => false, 'postal_code_first' => true],
        'DE' => ['postal_code' => '/^\d{5}$/D', 'region_required' => false, 'postal_code_first' => true],
        'FR' => ['postal_code' => '/^\d{5}$/D', 'region_required' => false, 'postal_code_first' => true],
        'NL' => ['postal_code' => '/^\d{4} ?[A-Za-z]{2}$/D', 'region_required' => false, 'postal_code_first' => true],
        'US' => ['postal_code' => '/^\d{5}(-\d{4})?$/D', 'region_required' => true, 'postal_code_first' => false],
    ],
];
