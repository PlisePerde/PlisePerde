<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A customer document that is kept as an unchangeable file once made (`generated_documents.type`, DOK-30).
 */
enum DocumentType: string
{
    case OrderConfirmation = 'order_confirmation';
    case WarrantyCertificate = 'warranty_certificate';
    case DeliveryReceipt = 'delivery_receipt';

    /**
     * Kept after the account is anonymised because the law requires the record (contract, delivery and warranty evidence);
     * every other stored document is deleted then (DOK-34, data-retention.md).
     */
    public function isLegalRecord(): bool
    {
        return in_array($this, [self::OrderConfirmation, self::DeliveryReceipt, self::WarrantyCertificate], true);
    }

    /**
     * The language groups the document prints; a missing key in one of them blocks the document in that language (DOK-11).
     *
     * @return list<string> translation keys: a whole group or a nested part of one
     */
    public function translationGroups(): array
    {
        return match ($this) {
            self::OrderConfirmation => ['documents.order_summary', 'documents.not_an_invoice', 'documents.number', 'documents.product', 'documents.size', 'documents.quantity', 'documents.carrier', 'documents_blocks.order', 'documents_blocks.customer', 'documents_blocks.line', 'documents_blocks.totals', 'documents_blocks.shipping', 'documents_blocks.commercial', 'documents_blocks.page', 'documents_extra.delivery_note.tracking', 'documents_extra.delivery_note.tracking_pending', 'order_statuses', 'legal_copy.payment', 'size_format', 'documents_files'],
            self::WarrantyCertificate => ['documents.warranty_certificate', 'documents.number', 'documents.delivered_on', 'documents.component', 'documents.warranty_period', 'documents.valid_until', 'documents.months', 'documents.warranty_legal_note', 'documents.components', 'documents_blocks.warranty', 'documents_blocks.commercial', 'size_format', 'documents_files'],
            self::DeliveryReceipt => ['documents.delivery_receipt', 'documents.number', 'documents_blocks.commercial', 'documents_files'],
        };
    }
}
