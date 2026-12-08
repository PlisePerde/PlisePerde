<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\StoredDocument;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Warranty\WarrantyCertificate;
use Illuminate\Support\Facades\DB;

/**
 * The documents a customer downloads for their own order (documents.md §5): always the stored file, audited (DOK-39). The
 * caller has checked that the order is theirs.
 */
final readonly class MemberDocuments
{
    public function __construct(private OrderConfirmation $confirmation, private WarrantyCertificate $warranty, private DeliveryReceipt $receipts, private AuditLogger $audit) {}

    public function confirmation(Order $order, ?User $member): StoredDocument
    {
        return $this->audited($order, $this->confirmation->stored($order), 'order_confirmation', $member);
    }

    public function warranty(Order $order, ?User $member): ?StoredDocument
    {
        $document = $this->warranty->stored($order);

        return $document instanceof StoredDocument ? $this->audited($order, $document, 'warranty_certificate', $member) : null;
    }

    /**
     * The certificate is offered only when some line carries a warranty term; otherwise the button would only say "not ready".
     */
    public function hasWarranty(Order $order): bool
    {
        return $this->warranty->hasTerms($order);
    }

    /**
     * A list that loaded the order with `Order::withDeliveryReceiptFlag()` answers from that column, so no row asks its own query.
     */
    public function hasDeliveryReceipt(Order $order): bool
    {
        if (array_key_exists(Order::DELIVERY_RECEIPT_FLAG, $order->getAttributes())) {
            return (bool) $order->getAttribute(Order::DELIVERY_RECEIPT_FLAG);
        }

        return DB::table('delivery_confirmations')->where('order_id', $order->id)->exists();
    }

    /**
     * The receipt of the latest confirmed installation of the order.
     */
    public function deliveryReceipt(Order $order, ?User $member): ?StoredDocument
    {
        $appointment = Appointment::query()->whereIn('id', DB::table('delivery_confirmations')->where('order_id', $order->id)->select('appointment_id'))->orderByDesc('id')->first();

        return $appointment === null ? null : $this->audited($order, $this->receipts->stored($appointment), 'delivery_receipt', $member);
    }

    private function audited(Order $order, StoredDocument $document, string $type, ?User $member): StoredDocument
    {
        $this->audit->record('documents', 'downloaded', 'Customer document downloaded', ['document' => $type, 'public_id' => $document->publicId, 'order' => $order->public_id, 'actor' => $member instanceof User ? 'customer' : 'guest'], $order, $member);

        return $document;
    }
}
