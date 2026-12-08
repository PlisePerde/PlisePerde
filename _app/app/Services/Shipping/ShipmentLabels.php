<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Models\Shipment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Documents\DocumentRenderer;

/**
 * The label a staff member downloads (DOK-24). A carrier label always shows the recipient, so it is given only to roles that
 * may see personal data; everyone else gets the shop's own label without recipient name, address or phone. Each download is
 * written to the audit log with the label source and whether personal data was included.
 */
final readonly class ShipmentLabels
{
    public const string PERSONAL_DATA_PERMISSION = 'view_personal_data';

    private const string SOURCE_CARRIER = 'carrier';

    private const string SOURCE_SYSTEM = 'system';

    public function __construct(private ShipmentLabelStore $store, private DocumentRenderer $documents, private AuditLogger $audit) {}

    public function download(Shipment $shipment, User $actor): string
    {
        $withRecipient = $actor->can(self::PERSONAL_DATA_PERMISSION);
        $carrierLabel = $withRecipient ? $this->store->read($shipment->public_id) : null;

        $this->audit->record('documents', 'downloaded', 'Shipping label downloaded', [
            'document' => 'shipping_label',
            'shipment' => $shipment->public_id,
            'source' => $carrierLabel === null ? self::SOURCE_SYSTEM : self::SOURCE_CARRIER,
            'personal_data' => $withRecipient,
        ], $shipment, $actor);

        return $carrierLabel ?? $this->documents->shippingLabelPdf($shipment, $withRecipient);
    }
}
