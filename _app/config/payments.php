<?php

declare(strict_types=1);

use App\Services\Payments\FakeHostedCheckoutProvider;
use App\Services\Payments\FakePaymentProvider;
use App\Services\Payments\IyzicoCheckoutProvider;
use App\Services\Payments\PayTrCheckoutProvider;

return [
    /*
    | Card providers by route code. The fake driver is only registered outside production; real drivers
    | (iyzico, PayTR) are added here when their accounts exist.
    */
    'providers' => [
        FakePaymentProvider::CODE => FakePaymentProvider::class,
    ],

    /*
    | Card providers whose payment form the provider hosts. "respond" is how the notification endpoint answers:
    | "ok" = plain text OK for a server-to-server call (PayTR); "redirect" = send the browser on to the order page (iyzico).
    | The fake driver exists outside production only (see routes and CardPaymentController).
    */
    'hosted' => [
        'paytr' => ['class' => PayTrCheckoutProvider::class, 'respond' => 'ok', 'method' => 'paytr'],
        'iyzico' => ['class' => IyzicoCheckoutProvider::class, 'respond' => 'redirect', 'method' => 'iyzico'],
        FakeHostedCheckoutProvider::CODE => ['class' => FakeHostedCheckoutProvider::class, 'respond' => 'ok', 'method' => 'paytr'],
    ],

    // Hosts the card payment page may frame (Content-Security-Policy frame-src), and only that page.
    'frame_sources' => ['https://www.paytr.com'],

    // Local, demo and test only (PAYMENTS_USE_FAKE_HOSTED=true): route card orders to the fake hosted form instead of a real provider, so
    // the card flow can be shown without provider keys (TD-018). Ignored in production, and ops:launch-check refuses it.
    'use_fake_hosted' => (bool) env('PAYMENTS_USE_FAKE_HOSTED', false),

    // Values the hosted card forms insist on when the order does not carry them (the form refuses an empty field). A missing
    // e-mail is replaced by the shop's own sender address. Whether the provider accepts the rest is confirmed with the real account.
    'hosted_fallbacks' => [
        'address' => '-',
        'city' => '-',
        'zip_code' => '00000',
        'country_code' => 'TR',
    ],

    // Region names the card forms know under another spelling than ICU's current English name (ICU says "Türkiye").
    'hosted_country_names' => ['TR' => 'Turkey'],

    // iyzico insists on a national id and a basket category; the shop collects no id (KVKK data minimisation), so a placeholder goes out (ADR-0120).
    'iyzico' => [
        'identity_number_placeholder' => '11111111111',
        'basket_category' => 'Perde',
    ],

    'webhook_signature_header' => 'X-Signature',

    // Seconds a worker holds a payment operation while it asks the provider (OperationLease); a dead process frees it after this.
    'operation_lease_seconds' => 120,

    // Months a cash-on-delivery refusal is kept; after that it no longer blocks the customer (data-retention.md, ADR-0139).

    // Minutes between the tries of a notification whose payment record is not there yet; after the last one the staff are told.
    'webhook_retry_minutes' => [1, 5, 15, 60],

    // Minutes a stored notification may stay `received` before the retry job takes it up (the handling process died).
    'webhook_stale_received_minutes' => 5,

    // Days a handled webhook keeps its verified body before `webhooks:prune` empties it (data-retention.md RET-08).
    'webhook_payload_retention_days' => 90,
];
