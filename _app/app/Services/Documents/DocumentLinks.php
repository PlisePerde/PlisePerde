<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Filament\PanelIds;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Settings\DocumentSettings;

/**
 * The address a document's QR code carries (DOK-18 to DOK-21). A customer document gets the signed, expiring order link whose
 * lifetime depends on the document type (`documents.qr_link_ttl_days`); an internal document gets the admin panel record, which
 * asks for a login and so never carries a customer link out of the building.
 */
final readonly class DocumentLinks
{
    public function __construct(private OrderLinks $orderLinks, private DocumentSettings $settings) {}

    public function customerLink(Order $order, string $documentType): string
    {
        return $this->orderLinks->signed($order, $this->ttlDays($documentType));
    }

    public function staffLink(Order $order): string
    {
        return OrderResource::getUrl('view', ['record' => $order], panel: PanelIds::ADMIN);
    }

    public function ttlDays(string $documentType): int
    {
        $configured = $this->settings->qr_link_ttl_days[$documentType] ?? null;

        return is_numeric($configured) && (int) $configured > 0
            ? (int) $configured
            : config()->integer('documents.qr_link_ttl_days.'.$documentType, config()->integer('documents.qr_link_ttl_days.default'));
    }
}
