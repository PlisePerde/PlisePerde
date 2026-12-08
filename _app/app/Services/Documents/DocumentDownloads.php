<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/**
 * Audited single-document downloads of the panel (DOK-39). The personal data decision is made here, from the
 * actor's permission, never from the request (DOK-24): without `view_personal_data` the delivery note is the anonymous one.
 */
final readonly class DocumentDownloads
{
    public const string PERSONAL_DATA_PERMISSION = 'view_personal_data';

    private const string LOG = 'documents';

    private const string EVENT = 'downloaded';

    public function __construct(private DocumentRenderer $renderer, private BarcodeLabelSource $labels, private AuditLogger $audit) {}

    public function deliveryNote(Shipment $shipment, User $actor): string
    {
        $withRecipient = $actor->can(self::PERSONAL_DATA_PERMISSION);
        $pdf = $this->renderer->deliveryNotePdf($shipment, $withRecipient);

        $this->audit->record(self::LOG, self::EVENT, 'Delivery note downloaded', [
            'document' => 'delivery_note',
            'shipment' => $shipment->public_id,
            'personal_data' => $withRecipient,
        ], $shipment, $actor);

        return $pdf;
    }

    public function orderLabels(Order $order, User $actor): string
    {
        $pdf = $this->renderer->barcodeLabelsPdf($this->labels->forOrder($order));

        $this->audit->record(self::LOG, self::EVENT, 'Barcode labels downloaded', ['document' => 'barcode_labels', 'order' => $order->public_id, 'personal_data' => false], $order, $actor);

        return $pdf;
    }
}
