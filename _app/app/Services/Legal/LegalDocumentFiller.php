<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Data\Legal\LegalOrderFacts;
use App\Exceptions\Legal\LegalFillException;
use App\Models\Order;
use App\Services\Content\RichText;

/**
 * Fills an approved legal text with the order's data by plain token replacement (YSL-19, YSL-21). The text is never compiled or
 * run as code. In production a seller detail that is empty stops the order (YSL-22, TCB-04); the rest are filled from the order.
 */
final readonly class LegalDocumentFiller
{
    /** @var list<string> seller details a contract cannot be made without; the EU representative and VERBİS are optional */
    private const array REQUIRED = ['{seller.title}', '{seller.address}', '{seller.phone}', '{seller.email}', '{seller.kep}', '{seller.mersis}', '{seller.tax_office}', '{seller.tax_number}', '{site.url}'];

    public function __construct(private SellerPlaceholders $seller, private OrderPlaceholders $order) {}

    /**
     * @throws LegalFillException
     */
    public function fill(string $body, Order $order): string
    {
        return $this->substitute($body, $this->order->values($order));
    }

    /**
     * @throws LegalFillException
     */
    public function fillFacts(string $body, LegalOrderFacts $facts): string
    {
        return $this->substitute($body, $this->order->valuesOf($facts));
    }

    /**
     * @param  array<string, string>  $orderValues
     */
    private function substitute(string $body, array $orderValues): string
    {
        $values = $this->seller->values() + $orderValues;

        if (app()->isProduction()) {
            $missing = array_values(array_filter(array_keys($values), static fn (string $token): bool => $values[$token] === '' && str_contains($body, $token) && in_array($token, self::REQUIRED, true)));

            if ($missing !== []) {
                throw LegalFillException::missing($missing);
            }
        }

        return LegalPlaceholders::substitute($body, $values);
    }

    /**
     * The immutable HTML copy of a filled text: every line is escaped, so a value can never add markup.
     */
    public function html(string $title, string $filled, string $locale): string
    {
        return view('pdf.legal-document', ['title' => $title, 'body' => RichText::render($filled), 'locale' => $locale])->render();
    }

    /**
     * @return list<string> the paragraphs of a filled text, split the same way on the payment page and in the stored copy
     */
    public function paragraphs(string $filled): array
    {
        $text = RichText::isMarkup($filled) ? RichText::plain(RichText::clean($filled), true) : trim($filled);

        return preg_split('/\R{2,}/u', $text) ?: [];
    }
}
