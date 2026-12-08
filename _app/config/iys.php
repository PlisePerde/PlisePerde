<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| İYS (docs/08-legal/iys.md IYS-12, IYS-13, IYS-23)
|--------------------------------------------------------------------------
| The deadline and retention values wait for the lawyer's confirmation (Q-14); the recommended defaults are used until then.
*/

return [
    // IYS-12: working days within which an event must reach the İYS (recommended default)
    'sync_deadline_business_days' => 3,

    // IYS-13: how often the İYS is asked for changes when it offers no notification
    'pull_interval_minutes' => 60,

    // minutes to wait before the 2nd, 3rd … try of an event that could not be delivered; after the last one the job is marked failed
    'retry_minutes' => [5, 15, 60, 360, 1440],

    // source written on a permission row that came from the İYS
    'inbound_source' => 'iys_sync',

    // REST driver (`messaging.iys_provider` = "iys"); the account values (user, password, İYS code, brand code) live in the encrypted messaging settings.
    'api' => [
        'base_url' => 'https://api.iys.org.tr',
        'timeout_seconds' => 15,
        'token_ttl_seconds' => 3000,
        'page_size' => 1000,
        // İYS wants local Turkish time without an offset.
        'timezone' => 'Europe/Istanbul',
        // Shop channel => İYS consent type (calls are not managed here: IYS-05).
        'types' => ['email' => 'EPOSTA', 'sms' => 'MESAJ'],
        // Shop action => İYS status.
        'statuses' => ['granted' => 'ONAY', 'withdrawn' => 'RET'],
        // Source value of a consent that was collected on the website; Q-82 keeps every recipient individual until the lawyer decides.
        'source' => 'HS_WEB',
        'recipient_type' => 'BIREYSEL',
    ],

    // Minutes a worker keeps a send claimed before another worker may take it over.
    'lease_minutes' => 10,
];
