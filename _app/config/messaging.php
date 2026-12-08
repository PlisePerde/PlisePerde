<?php

declare(strict_types=1);

return [
    /*
    | Header that carries the signature of an SMS carrier's delivery report (verified on the raw body).
    */
    'webhook_signature_header' => 'X-Signature',

    /*
    | Days a send record keeps the recipient's address (proof of the send, frequency limit). After that the address is removed
    | and only the masked form stays. Empty keeps it without limit. The period is a legal decision (data-retention.md).
    */
    'recipient_retention_days' => 365,

    /*
    | Netgsm SMS API v3. The sandbox host sends no SMS and costs nothing. `iys_filter` NONE means Netgsm applies no İYS filter of its own:
    | a commercial message only reaches the carrier after ConsentGate has checked the İYS-confirmed permission (ADR-0120).
    */
    /*
    | The zone used for a country that has more than one (or whose single list entry is not the one people live in), for quiet
    | hours and the daily cap (BLD-39). A country with one zone needs no entry.
    */
    'country_timezones' => [
        'TR' => 'Europe/Istanbul',
        'DE' => 'Europe/Berlin',
        'FR' => 'Europe/Paris',
        'NL' => 'Europe/Amsterdam',
        'GB' => 'Europe/London',
        'ES' => 'Europe/Madrid',
        'PT' => 'Europe/Lisbon',
    ],

    'netgsm' => [
        'live_url' => 'https://ext-api.netgsm.com.tr',
        'sandbox_url' => 'https://ext-sandbox.netgsm.com.tr',
        'timeout_seconds' => 15,
        'token_ttl_seconds' => 300,
        'iys_filter' => 'NONE',
        'report_timezone' => 'Europe/Istanbul',
    ],
];
