<?php

declare(strict_types=1);

use App\Services\Invoicing\FakeEInvoiceProvider;
use App\Services\Invoicing\IyzicoEInvoiceProvider;
use App\Services\Invoicing\LogoEInvoiceProvider;
use App\Services\Invoicing\ParasutEInvoiceProvider;

return [
    /*
    | E-invoice / e-archive integrators by `integrations.e_invoice_driver`. The fake driver is only registered outside production.
    | Every endpoint and field a real driver uses is traced to the integrator's own developer documentation in
    | docs/02-architecture/integrations.md §2.5; nothing is guessed.
    */
    'drivers' => [
        'fake' => FakeEInvoiceProvider::class,
        'parasut' => ParasutEInvoiceProvider::class,
        'logo' => LogoEInvoiceProvider::class,
        'iyzico' => IyzicoEInvoiceProvider::class,
    ],

    // Credential keys each real driver needs inside `integrations.e_invoice_credentials` before it can issue a document.
    'credentials' => [
        'parasut' => ['company_id', 'client_id', 'client_secret', 'refresh_token'],
        'logo' => [],
        'iyzico' => [],
    ],

    /*
    | Drivers whose official API documentation could not be verified (27.11.2026). They cannot be chosen in the panel and a
    | document sent to them fails with this reason instead of a guessed call. The value is a key under `e_invoice.unavailable`.
    */
    'unavailable' => [
        'logo' => 'logo',
        'iyzico' => 'iyzico',
    ],

    // Days after delivery within which the sale document must be issued (VUK article 231 allows seven); the accountant confirms the
    // figure and the starting event (Q-15).
    'issue_deadline_days' => 7,

    // The country whose buyers are domestic for the legal documents (ISO 3166-1 alpha-2); the others are written as abroad.
    'domestic_country' => 'TR',

    // The 11-digit value an e-archive document carries for a domestic person who gave no T.C. identity number (Q-125).
    'individual_placeholder_tax_number' => '11111111111',

    // The fake driver's name; it never runs in production.
    'fake_driver' => 'fake',

    // Legal documents are cut in Turkish lira only until the accountant decides about foreign sales (Q-15).
    'document_locale' => 'tr',

    // Product codes of the document lines that are not order items.
    'lines' => [
        'shipping_code' => 'SHIPPING',
        'credit_code' => 'REFUND',
        'supplement_code' => 'MEASUREMENT_ADJUSTMENT',
    ],

    'files' => [
        // Private disk: an invoice is personal and financial data (DOK-32).
        'disk' => 'local',
        'directory' => 'invoices',
        'upload_directory' => 'invoices/uploads',
        'max_upload_kb' => 5120,
        // How long the customer's e-mail waits for the integrator's PDF before it goes with the link alone.
        'pdf_wait_minutes' => 60,
    ],

    'provider_outcomes' => [
        // The integrator's own state words (lower case) that mean the document no longer stands: cancelled, or refused by the portal (J-03).
        'cancelled' => ['cancelled', 'canceled', 'cancel', 'iptal', 'iptal_edildi', 'void', 'voided'],
        'rejected' => ['rejected', 'refused', 'declined', 'red', 'reddedildi', 'ret'],
    ],

    'retry' => [
        // `invoices:sync` picks up documents the outbox gave up on, oldest first.
        'batch' => 50,
        'min_age_minutes' => 15,
    ],

    /*
    | Where staff look a document up at the integrator's own panel. `{scope}` is the account the document was cut under (the company
    | id for Paraşüt). Not a deep link: Paraşüt documents are kept by their e-document id, which its panel does not address, so the
    | document number on the page is the reference to search with. A driver without an entry has no panel link (N-02).
    */
    'panels' => [
        'parasut' => 'https://uygulama.parasut.com/{scope}/',
    ],

    // Documents the integrator may cancel or refuse later are asked about again by `invoices:sync` (J-03).
    'status_poll' => [
        // Hours between two questions about the same document.
        'recheck_hours' => 6,
        // Documents older than this are no longer asked about.
        'max_age_days' => 30,
        // Documents asked about per run.
        'batch' => 50,
    ],

    'http' => [
        'timeout_seconds' => 20,
        'connect_timeout_seconds' => 5,
        // Automatic repeats of a read (GET) on a connection error or 5xx; writes are repeated by the outbox with their idempotency key.
        'read_retries' => 2,
        'read_retry_sleep_ms' => 300,
    ],

    'parasut' => [
        // Hosts from devhub.parasut.com (OAuth guide, OpenAPI 4.1.0 `servers`). The staging API host is not in the public documents.
        'environments' => [
            'production' => [
                'api_base_url' => 'https://api.parasut.com/v4',
                'identity_base_url' => 'https://id.parasut.com/realms/parasut',
            ],
            'staging' => [
                'api_base_url' => null,
                'identity_base_url' => 'https://id-staging.parasut.com/realms/parasut',
            ],
        ],
        'authorize_path' => '/protocol/openid-connect/auth',
        'token_path' => '/protocol/openid-connect/token',
        'scope' => 'openid offline_access',
        'identity_provider_hint' => 'parasut',
        // Seconds taken off `expires_in` so a token is never used in its last moments.
        'token_skew_seconds' => 60,
        'token_lock_seconds' => 15,
        // A 429 closes the driver for this long; the documents wait in the outbox meanwhile (the response names no header).
        'rate_limit_cooldown_seconds' => 15,
        // An e-document is created by a background job at Paraşüt: polled this often, then left to the next outbox attempt.
        'job_poll_attempts' => 5,
        'job_poll_sleep_ms' => 1500,
        // Paraşüt keeps a job's state for 15 minutes after its last update.
        'job_ttl_minutes' => 15,
        'currencies' => ['TRY' => 'TRL', 'USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP'],
        // `internet_sale.payment_type` values of the e-archive form, by our order payment method.
        'payment_types' => [
            'iyzico' => 'KREDIKARTI/BANKAKARTI',
            'paytr' => 'KREDIKARTI/BANKAKARTI',
            'bank_transfer' => 'EFT/HAVALE',
            'cash_on_delivery' => 'KAPIDAODEME',
        ],
        'payment_platforms' => [
            'iyzico' => 'iyzico',
            'paytr' => 'PayTR',
        ],
        'default_scenario' => 'basic',
        'scenarios' => ['basic', 'commercial'],
    ],
];
