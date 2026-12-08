<?php

declare(strict_types=1);

use App\Services\Reconciliation\Checks\CodCollectionCheck;
use App\Services\Reconciliation\Checks\CodRefusalCheck;
use App\Services\Reconciliation\Checks\ExpiredBankTransferCheck;
use App\Services\Reconciliation\Checks\FxUsageCheck;
use App\Services\Reconciliation\Checks\HolidayCalendarCheck;
use App\Services\Reconciliation\Checks\InventoryCheck;
use App\Services\Reconciliation\Checks\InvoiceDeadlineCheck;
use App\Services\Reconciliation\Checks\InvoiceStatusCheck;
use App\Services\Reconciliation\Checks\MaterialShortagesCheck;
use App\Services\Reconciliation\Checks\OpenReservationsCheck;
use App\Services\Reconciliation\Checks\OrderAmountsCheck;
use App\Services\Reconciliation\Checks\OutboxAgeCheck;
use App\Services\Reconciliation\Checks\PurchaseReceiptsCheck;
use App\Services\Reconciliation\Checks\ShipmentQuantitiesCheck;
use App\Services\Reconciliation\Checks\TaxComponentsCheck;
use App\Services\Reconciliation\Checks\WebhookAgeCheck;

return [

    // The reports of monitoring.md section 4 (`ops:reconcile`). The payment report is `payments:reconcile-daily`.
    'checks' => [
        InventoryCheck::class,
        ExpiredBankTransferCheck::class,
        OrderAmountsCheck::class,
        FxUsageCheck::class,
        InvoiceStatusCheck::class,
        InvoiceDeadlineCheck::class,
        OpenReservationsCheck::class,
        PurchaseReceiptsCheck::class,
        ShipmentQuantitiesCheck::class,
        MaterialShortagesCheck::class,
        TaxComponentsCheck::class,
        CodRefusalCheck::class,
        CodCollectionCheck::class,
        OutboxAgeCheck::class,
        WebhookAgeCheck::class,
        HolidayCalendarCheck::class,
    ],

    // Severity class a check's findings are written with (DF-04): info, warning or critical. A check not listed is a warning.
    'severities' => [
        'inventory_ledger' => 'critical',
        'order_amounts' => 'critical',
        'tax_components' => 'critical',
        'fx_usage' => 'critical',
        'payment_effects' => 'critical',
        'refund_capacity' => 'critical',
        'psp_settlement' => 'critical',
        'order_totals' => 'critical',
        'cod_difference' => 'critical',
        'holiday_calendar' => 'info',
        'outbox_age' => 'info',
        'webhook_age' => 'info',
    ],

    // The expiry task runs every minute; a deadline this far in the past means it did not.
    'expiry_grace_minutes' => 60,

    // An unpublished outbox message or unhandled webhook older than this is reported.
    'queue_age_minutes' => 60,

    // Days after delivery by which the carrier's cash must be recorded as collected.
    'cod_collection_days' => 7,

    // From this month on, the public holidays of the next year must be in the calendar.
    'next_year_holidays_from_month' => 11,

    // How long after delivery the sale document may still be missing.
    'invoice_grace_hours' => 24,

    // Orders older than this are not read again by the rate and invoice reports.
    'order_window_days' => 90,
];
