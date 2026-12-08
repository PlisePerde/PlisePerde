<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\StoredDocument;
use App\Enums\DocumentType;
use App\Exceptions\Documents\MissingDocumentTranslationException;
use App\Models\Order;

/**
 * The order confirmation (documents.md §1): made when the order is placed, in the customer's language, stored once and
 * handed out unchanged afterwards (DOK-30) — attached to the "order received" e-mail (DOK-38) and downloadable in the
 * customer panel. Staff who need today's state download a fresh order summary instead.
 */
final readonly class OrderConfirmation
{
    public function __construct(private DocumentArchive $archive, private DocumentLocale $locales, private DocumentRenderer $renderer) {}

    /**
     * @throws MissingDocumentTranslationException
     */
    public function stored(Order $order): StoredDocument
    {
        $locale = $this->locales->forOrder($order);

        return $this->archive->remember(DocumentType::OrderConfirmation, 'order', $order->id, $locale, $order->order_number,
            fn (): string => $this->renderer->orderSummaryPdf($order, $locale), $order->user_id)
            ?? throw new \LogicException('An order confirmation is always renderable.');
    }
}
