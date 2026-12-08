<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Enums\OrderStatus;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\DB;

/**
 * Daily e-invoice report: with an invoice integrator chosen, every delivered order older than the grace period has an
 * issued sale document, and no document is left in the failed state.
 */
final readonly class InvoiceStatusCheck implements ReconciliationCheck
{
    public const string KEY = 'invoice_status';

    public function __construct(private IntegrationSettings $integrations) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $differences = array_values(DB::table('invoices as i')->join('orders as o', 'o.id', '=', 'i.order_id')->where('i.status', 'failed')->orderBy('i.id')->pluck('o.public_id')
            ->map(static fn (mixed $publicId): Difference => new Difference('order:'.$publicId, 'invoice_failed'))->all());

        if (blank($this->integrations->e_invoice_driver)) {
            return $differences;
        }

        $missing = DB::table('orders as o')
            ->whereIn('o.status', [OrderStatus::Delivered->value, OrderStatus::Completed->value])
            ->where('o.updated_at', '<', now()->subHours(config()->integer('reconciliation.invoice_grace_hours')))
            ->where('o.created_at', '>=', now()->subDays(config()->integer('reconciliation.order_window_days')))
            ->whereNotExists(static fn ($query) => $query->from('invoices as i')->whereColumn('i.order_id', 'o.id')->where('i.kind', 'sale')->where('i.status', 'issued'))
            ->orderBy('o.id')->pluck('o.public_id');

        return [...$differences, ...array_values($missing->map(static fn (mixed $publicId): Difference => new Difference('order:'.$publicId, 'invoice_missing'))->all())];
    }
}
