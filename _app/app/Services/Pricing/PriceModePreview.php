<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\ValidConfiguration;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Product;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\CountryZones;
use LogicException;

/**
 * What the home-country customer pays for a few real products now and after the way catalogue amounts are read is switched
 * (CY-01). The same calculator and the same display functions as the shop, only told which way to read the amounts.
 */
final readonly class PriceModePreview
{
    private const int EXAMPLES = 3;

    private const int CANDIDATES = 12;

    public function __construct(private StartingPrice $starting, private PricingService $pricing, private PriceDisplay $display, private CountryZones $zones, private MoneyFormatter $money) {}

    /**
     * @return list<array{name: string, now: string, after: string}>
     */
    public function examples(bool $afterIncludesTax): array
    {
        $home = $this->zones->home();
        $examples = [];

        foreach (Product::query()->where('status', 'published')->with('translations')->orderBy('id')->limit(self::CANDIDATES)->get() as $product) {
            $configuration = $this->starting->configuration($product);

            if (! $configuration instanceof ValidConfiguration) {
                continue;
            }

            try {
                $amounts = [];

                foreach ([! $afterIncludesTax, $afterIncludesTax] as $included) {
                    $price = $this->pricing->price($configuration, null, $included);
                    $amounts[] = $this->money->format($this->display->money($this->display->gross($price->unitNetMinor, $product, $home, $price->enteredUnitMinor), $home), app()->getLocale());
                }
            } catch (InvalidConfigurationException|LogicException) {
                continue;
            }

            $examples[] = ['name' => (string) ($product->translated('name', app()->getLocale()) ?? $product->public_id), 'now' => $amounts[0], 'after' => $amounts[1]];

            if (count($examples) === self::EXAMPLES) {
                break;
            }
        }

        return $examples;
    }
}
