<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Postal code shapes by country (glossary "posta kodu", translation.md section 6: address forms follow the country)
|--------------------------------------------------------------------------
| ISO 3166-1 alpha-2 => [pattern, example shown in the error]. Published national formats of Turkey and the delivery
| countries of the EU. A country without an entry accepts any text up to the column length: a wrong rule would block a real
| address.
*/

return [
    'countries' => [
        'TR' => ['/^\d{5}$/', '34000'],
        'AT' => ['/^\d{4}$/', '1010'],
        'BE' => ['/^\d{4}$/', '1000'],
        'BG' => ['/^\d{4}$/', '1000'],
        'CH' => ['/^\d{4}$/', '8001'],
        'CY' => ['/^\d{4}$/', '1010'],
        'CZ' => ['/^\d{3} ?\d{2}$/', '110 00'],
        'DE' => ['/^\d{5}$/', '10115'],
        'DK' => ['/^\d{4}$/', '2100'],
        'EE' => ['/^\d{5}$/', '10111'],
        'ES' => ['/^\d{5}$/', '28001'],
        'FI' => ['/^\d{5}$/', '00100'],
        'FR' => ['/^\d{5}$/', '75001'],
        'GR' => ['/^\d{3} ?\d{2}$/', '105 57'],
        'HR' => ['/^\d{5}$/', '10000'],
        'HU' => ['/^\d{4}$/', '1011'],
        'IE' => ['/^[A-Za-z]\d[\dWw] ?[0-9A-Za-z]{4}$/', 'D02 X285'],
        'IT' => ['/^\d{5}$/', '00118'],
        'LT' => ['/^(LT-)?\d{5}$/', 'LT-01100'],
        'LU' => ['/^(L-)?\d{4}$/', '1009'],
        'LV' => ['/^(LV-)?\d{4}$/', 'LV-1050'],
        'MT' => ['/^[A-Za-z]{3} ?\d{4}$/', 'VLT 1117'],
        'NL' => ['/^\d{4} ?[A-Za-z]{2}$/', '1012 AB'],
        'PL' => ['/^\d{2}-\d{3}$/', '00-001'],
        'PT' => ['/^\d{4}-\d{3}$/', '1000-001'],
        'RO' => ['/^\d{6}$/', '010011'],
        'SE' => ['/^\d{3} ?\d{2}$/', '111 20'],
        'SI' => ['/^\d{4}$/', '1000'],
        'SK' => ['/^\d{3} ?\d{2}$/', '811 01'],
    ],
];
