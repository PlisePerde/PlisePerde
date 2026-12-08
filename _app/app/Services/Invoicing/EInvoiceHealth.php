<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Enums\InvoiceStatus;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * How the integrator connection has been doing: the last test somebody ran and the invoices that failed (CM-03). Read only.
 */
final class EInvoiceHealth
{
    public function lastTestLine(): string
    {
        $row = DB::table('activity_log')->where('log_name', 'invoice')->where('event', 'connection_tested')->orderByDesc('id')->first(['properties', 'created_at']);

        if ($row === null) {
            return (string) __('order_ops.e_invoice_health.never');
        }

        $properties = json_decode((string) $row->properties, true);

        return (string) __(is_array($properties) && ($properties['ok'] ?? false) ? 'order_ops.e_invoice_health.passed' : 'order_ops.e_invoice_health.failed', [
            'when' => app(ShopClock::class)->panelDateTime(Carbon::parse((string) $row->created_at, 'UTC')),
        ]);
    }

    public function problemCount(): int
    {
        return DB::table('invoices')->where('status', InvoiceStatus::Failed->value)->count();
    }
}
