<?php

declare(strict_types=1);

use App\Services\Regions\EvdsExchangeRateProvider;
use App\Services\Regions\FakeExchangeRateProvider;

return [
    /*
    | Rate sources by the value of regions.fx_provider. The fake source exists outside production only.
    */
    'providers' => [
        'tcmb_evds' => EvdsExchangeRateProvider::class,
        'fake' => FakeExchangeRateProvider::class,
    ],

    'evds' => [
        // EVDS version 3; the former evds2 address no longer answers data requests (checked with a live key on 29.11.2026).
        'base_url' => 'https://evds3.tcmb.gov.tr/igmevdsms-dis/',
        // Series code per rate kind; {currency} is the foreign currency code. The key goes in the `key` header.
        'series' => [
            'forex_buying' => 'TP.DK.{currency}.A.YTL',
            'forex_selling' => 'TP.DK.{currency}.S.YTL',
            'banknote_buying' => 'TP.DK.{currency}.A.EF.YTL',
            'banknote_selling' => 'TP.DK.{currency}.S.EF.YTL',
        ],
        // Days looked back for the newest published value (weekends and holidays have none).
        'lookback_days' => 10,
        'timeout_seconds' => 15,
    ],

    // A visitor who needs a missing or older-than-today rate triggers one fetch; the next attempt for the same currency waits this long.
    'on_demand_retry_seconds' => 300,

    // BLG-16: a failed daily read is tried again this often, this many times a day (the first try is at `regions.fx_update_time`).
    'retry_interval_minutes' => 15,
    'max_attempts' => 8,

    // A hand-typed rate this far (in basis points) from the last stored one is saved only after a second confirmation (ADR 0297).
    'manual_confirmation_basis_points' => 1000,

    'default_rate_kind' => 'forex_selling',
    // The calendar of the rate source: the central bank publishes by Turkish time, so "today's rate" is a day there whatever the shop's own
    // `general.timezone` is. A second copy of the shop setting on purpose, not a duplicate (ADR 0079).
    'timezone' => 'Europe/Istanbul',
];
