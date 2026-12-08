<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Services\Localization\Locales;
use App\Settings\LegalSettings;

/**
 * Launch gate for the product safety information a product page owes buyers abroad (H-04, Regulation (EU) 2023/988
 * article 19): the manufacturer's postal and electronic address. A shop that sells in its home language only is not asked.
 */
final readonly class ProductSafetyCheck
{
    public function __construct(private Locales $locales, private LegalSettings $legal) {}

    /**
     * @return list<string>
     */
    public function problems(): array
    {
        if (count($this->locales->active()) < 2) {
            return [];
        }

        $problems = [];

        foreach (['product_manufacturer', 'product_manufacturer_email'] as $key) {
            if (trim((string) $this->legal->{$key}) === '') {
                $problems[] = "legal.{$key} is empty: product pages sold abroad must name the manufacturer with a postal and an electronic address (GPSR article 19).";
            }
        }

        return $problems;
    }
}
