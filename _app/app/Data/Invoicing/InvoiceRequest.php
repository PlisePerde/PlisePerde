<?php

declare(strict_types=1);

namespace App\Data\Invoicing;

/**
 * What the integrator needs to cut a document. Amounts are tax-inclusive minor units; credit documents name the sale
 * document they correct. Buyer, lines and dates come from `InvoiceRequestFactory`; a driver that needs them and gets none
 * must fail instead of filling them in.
 */
final readonly class InvoiceRequest
{
    /**
     * @param  string  $kind  sale, return or cancellation
     * @param  string  $documentType  e_archive or e_invoice
     * @param  list<InvoiceLine>  $lines
     * @param  string|null  $issueDate  the shop's day, YYYY-MM-DD
     * @param  string|null  $orderDate  the shop's day the order was placed, YYYY-MM-DD
     */
    public function __construct(
        public string $operationKey,
        public string $kind,
        public string $documentType,
        public string $orderNumber,
        public string $currencyCode,
        public int $totalMinor,
        public int $taxMinor,
        public ?string $relatedDocumentNumber = null,
        public ?string $buyerTaxNumber = null,
        public ?InvoiceBuyer $buyer = null,
        public array $lines = [],
        public ?string $issueDate = null,
        public ?string $orderDate = null,
        public ?string $paymentMethod = null,
        public int $currencyExponent = 2,
    ) {}
}
