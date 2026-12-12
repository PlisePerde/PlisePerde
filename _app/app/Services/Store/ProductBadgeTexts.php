<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Settings\AppearanceSettings;

/**
 * The words of the "Made to Measure" and "New" badges: the text the shop wrote for the language in Appearance Settings, otherwise the
 * language file's wording. The product page and the comparison table say the same thing.
 */
final readonly class ProductBadgeTexts
{
    public function __construct(private AppearanceSettings $appearance) {}

    public function madeToMeasure(): string
    {
        return $this->pick($this->appearance->made_to_measure_badge_text, 'product_page.badge.made_to_measure');
    }

    public function new(): string
    {
        return $this->pick($this->appearance->new_badge_text, 'product_page.badge.new');
    }

    /**
     * @param  array<string, string>  $written
     */
    private function pick(array $written, string $fallbackKey): string
    {
        $text = trim($written[app()->getLocale()] ?? '');

        return $text !== '' ? $text : (string) __($fallbackKey);
    }
}
