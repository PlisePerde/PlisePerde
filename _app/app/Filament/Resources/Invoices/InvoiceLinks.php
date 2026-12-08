<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

/**
 * Where a document leads: its order and the documents tied to it, each only for staff who may open them
 * (docs/06-panels/blueprints/admin-invoice.md, J-04).
 */
final class InvoiceLinks
{
    public static function order(int $orderId): ?string
    {
        $order = Order::query()->find($orderId);

        return $order instanceof Order && OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : null;
    }

    public static function document(Invoice $invoice): ?string
    {
        return Auth::user()?->can('view', $invoice) ? InvoiceResource::getUrl('view', ['record' => $invoice]) : null;
    }

    /**
     * The document this one corrects, and the documents that correct this one.
     *
     * @return list<array{label: string, url: string|null}>
     */
    public static function related(Invoice $invoice): array
    {
        $related = Invoice::query()->where('related_invoice_id', $invoice->id);
        if ($invoice->related_invoice_id !== null) {
            $related->orWhere('id', $invoice->related_invoice_id);
        }

        return array_values($related->orderBy('id')->get()->map(static fn (Invoice $other): array => [
            'label' => ($other->document_number ?? '—').' · '.__('admin.invoices.kinds.'.$other->kind).' · '.__('admin.invoices.statuses.'.$other->status),
            'url' => self::document($other),
        ])->all());
    }
}
