<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Content\RichText;
use App\Settings\LegalSettings;

/**
 * What the product safety block states: the manufacturer and the responsible operator from the legal settings, the product's own warning
 * and the notices its data triggers. The page asks it to know whether the block (a tab) exists at all, the block asks it to print.
 */
final readonly class ProductSafetyContent
{
    public function __construct(private LegalSettings $legal) {}

    /**
     * @param  list<array{key: string, text: string, url: string|null}>  $notices
     * @return array{manufacturer: string, operator: string, warning: string, notices: list<array{key: string, text: string, url: string|null}>}|null null when there is nothing to say
     */
    public function for(?string $warning, array $notices): ?array
    {
        $filled = static fn (?string $value): bool => $value !== null && trim($value) !== '';
        $operator = implode(', ', array_filter([$this->legal->product_safety_operator_name, $this->legal->product_safety_operator_address, $this->legal->product_safety_operator_email], $filled));
        $manufacturer = implode(', ', array_filter([trim((string) $this->legal->product_manufacturer), trim((string) $this->legal->product_manufacturer_email)], static fn (string $value): bool => $value !== ''));
        $clean = RichText::clean($warning);

        return $operator === '' && $manufacturer === '' && $clean === '' && $notices === []
            ? null
            : ['manufacturer' => $manufacturer, 'operator' => $operator, 'warning' => $clean, 'notices' => $notices];
    }
}
