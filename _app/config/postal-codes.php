<?php

declare(strict_types=1);

/**
 * How a postal code is typed per country (design system: postal-code-field). `mask` uses `#` for a digit, `A` for a letter and
 * `*` for a letter or digit; any other character is written as it is. The pattern of a country that is missing here comes from
 * `customers.address_formats`, so the checkout and this field agree on what a valid code is.
 */
return [
    'default' => ['mask' => '**********', 'example' => 'AB1 2CD', 'inputmode' => 'text', 'pattern' => null],
    'countries' => [
        'TR' => ['mask' => '#####', 'example' => '34000', 'inputmode' => 'numeric', 'pattern' => '/^\d{5}$/D'],
        'DE' => ['mask' => '#####', 'example' => '10115', 'inputmode' => 'numeric', 'pattern' => null],
        'FR' => ['mask' => '#####', 'example' => '75001', 'inputmode' => 'numeric', 'pattern' => null],
        'NL' => ['mask' => '#### AA', 'example' => '1012 AB', 'inputmode' => 'text', 'pattern' => null],
        'US' => ['mask' => '#####-####', 'example' => '90210', 'inputmode' => 'numeric', 'pattern' => null],
    ],
];
