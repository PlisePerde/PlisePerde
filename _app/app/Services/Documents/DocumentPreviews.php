<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/**
 * The panel preview of a document before it is printed or sent (DOK-37), as the PDF or as the same template in the browser,
 * printable there with `@media print` (DOK-08). The version shown follows the viewer's permissions; the internal workshop
 * sheets are always the anonymous, priceless ones. Every preview is audited (DOK-39).
 */
final readonly class DocumentPreviews
{
    public const string ORDER_SUMMARY = 'order_summary';

    public const string PRODUCTION_SHEET = 'production_sheet';

    public const string PICKING_LIST = 'picking_list';

    public const string DELIVERY_NOTE = 'delivery_note';

    /** The types a preview of an order offers; the delivery note belongs to a shipment. */
    public const array ORDER_TYPES = [self::ORDER_SUMMARY, self::PRODUCTION_SHEET, self::PICKING_LIST];

    public function __construct(private DocumentRenderer $renderer, private AuditLogger $audit) {}

    /**
     * Whether this member may see this type of an order or shipment at all.
     */
    public function may(User $viewer, string $type, Order $order): bool
    {
        if (! $viewer->can('view', $order) && ! $viewer->can('ViewAny:Document')) {
            return false;
        }

        // The summary carries prices and the customer, so it needs both permissions (DOK-23).
        return $type !== self::ORDER_SUMMARY || ($viewer->can('view_prices') && $viewer->can(DocumentDownloads::PERSONAL_DATA_PERMISSION));
    }

    public function ofOrder(User $viewer, string $type, Order $order, bool $asHtml): string
    {
        $document = match ($type) {
            self::ORDER_SUMMARY => $asHtml ? $this->renderer->orderSummaryHtml($order) : $this->renderer->orderSummaryPdf($order),
            self::PRODUCTION_SHEET => $asHtml ? $this->renderer->productionSheetHtml($order) : $this->renderer->productionSheetPdf($order),
            self::PICKING_LIST => $asHtml ? $this->renderer->pickingListHtml($order) : $this->renderer->pickingListPdf($order),
            default => throw new \InvalidArgumentException('Unknown document type.'),
        };

        $this->audit->record('documents', 'previewed', 'Document previewed', ['document' => $type, 'order' => $order->public_id, 'personal_data' => $type === self::ORDER_SUMMARY, 'format' => $asHtml ? 'html' : 'pdf'], $order, $viewer);

        return $document;
    }

    public function ofShipment(User $viewer, Shipment $shipment, bool $asHtml): string
    {
        $withRecipient = $viewer->can(DocumentDownloads::PERSONAL_DATA_PERMISSION);
        $document = $asHtml ? $this->renderer->deliveryNoteHtml($shipment, $withRecipient) : $this->renderer->deliveryNotePdf($shipment, $withRecipient);

        $this->audit->record('documents', 'previewed', 'Document previewed', ['document' => self::DELIVERY_NOTE, 'shipment' => $shipment->public_id, 'personal_data' => $withRecipient, 'format' => $asHtml ? 'html' : 'pdf'], $shipment, $viewer);

        return $document;
    }
}
