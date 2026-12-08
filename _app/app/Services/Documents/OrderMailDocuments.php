<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\StoredDocument;
use App\Enums\OrderStatus;
use App\Models\Appointment;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Legal\LegalCopyArchive;
use App\Services\Warranty\WarrantyCertificate;
use Illuminate\Support\Facades\DB;

/**
 * The files that travel with an order's status e-mail (DOK-38), each one the stored copy, marked as sent and audited
 * (DOK-39). A customer document with a missing translation stops the whole e-mail, which the outbox retries (documents.md
 * "Sınır Durumları": `blocked_missing_locale`).
 */
final readonly class OrderMailDocuments
{
    public function __construct(
        private LegalCopyArchive $legal,
        private OrderConfirmation $confirmation,
        private WarrantyCertificate $warranty,
        private DeliveryReceipt $receipt,
        private DocumentArchive $archive,
        private AuditLogger $audit,
    ) {}

    /**
     * @return list<array{name: string, bytes: string}>
     */
    public function for(Order $order, OrderStatus $status): array
    {
        return match ($status) {
            OrderStatus::Placed => [...$this->legal->forOrder($order->id), ...$this->sent($order, [$this->confirmation->stored($order)])],
            OrderStatus::Delivered => $this->sent($order, $this->deliveryDocuments($order)),
            default => [],
        };
    }

    /**
     * @return list<StoredDocument>
     */
    private function deliveryDocuments(Order $order): array
    {
        $documents = [];
        $warranty = $this->warranty->stored($order);

        if ($warranty instanceof StoredDocument) {
            $documents[] = $warranty;
        }

        foreach (Appointment::query()->where('order_id', $order->id)->whereIn('id', DB::table('delivery_confirmations')->where('order_id', $order->id)->select('appointment_id'))->orderBy('id')->get() as $appointment) {
            $documents[] = $this->receipt->stored($appointment);
        }

        return $documents;
    }

    /**
     * @param  list<StoredDocument>  $documents
     * @return list<array{name: string, bytes: string}>
     */
    private function sent(Order $order, array $documents): array
    {
        return array_map(function (StoredDocument $document) use ($order): array {
            $this->archive->markSent($document);
            $this->audit->record('documents', 'attached', 'Customer document attached to an e-mail', ['document' => $document->publicId, 'order' => $order->public_id], $order);

            return ['name' => $document->fileName, 'bytes' => $document->bytes];
        }, $documents);
    }
}
