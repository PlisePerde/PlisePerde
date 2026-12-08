<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Product;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\StartingPrice;
use App\Services\Regions\BaseCurrency;
use LogicException;

/**
 * What a member of a group would pay for a product, computed by the same price engine the shop uses (U-02). Nothing is saved.
 * The product's default fabric and options are used, with the typed size when one is given. Amounts are net of VAT.
 */
final readonly class GroupPriceSimulation
{
    public function __construct(private StartingPrice $defaults, private ConfigurationValidator $validator, private PricingService $pricing, private MoneyFormatter $money, private BaseCurrency $currency) {}

    /**
     * @return array{ok: bool, lines: list<string>}
     */
    public function run(int $groupId, int $productId, ?int $widthMm, ?int $heightMm): array
    {
        $product = Product::query()->find($productId);
        $configuration = $product instanceof Product ? $this->defaults->configuration($product) : null;

        if (! $configuration instanceof ValidConfiguration) {
            return ['ok' => false, 'lines' => [(string) __('order_ops.group.no_default')]];
        }

        try {
            if ($widthMm !== null && $heightMm !== null) {
                $configuration = $this->validator->validate(new PriceRequest($configuration->product->id, $configuration->variant->id, $widthMm, $heightMm, $configuration->optionIds()));
            }

            $retail = $this->pricing->price($configuration);
            $member = $this->pricing->price($configuration, $groupId);
        } catch (InvalidConfigurationException $exception) {
            return ['ok' => false, 'lines' => [$exception->userMessage()]];
        } catch (LogicException) {
            return ['ok' => false, 'lines' => [(string) __('order_ops.group.no_default')]];
        }

        $amount = fn (int $minor): string => $this->money->formatMinor($minor, $this->currency->code(), app()->getLocale());
        $rule = match (true) {
            $member->groupPriceListed => (string) __('order_ops.group.rule_list'),
            $member->groupDiscountBp !== null => (string) __('order_ops.group.rule_percent', ['value' => $this->money->percent($member->groupDiscountBp, app()->getLocale())]),
            default => (string) __('order_ops.group.rule_none'),
        };

        return ['ok' => true, 'lines' => [
            (string) __('order_ops.group.retail', ['amount' => $amount($retail->unitNetMinor)]),
            (string) __('order_ops.group.member', ['amount' => $amount($member->unitNetMinor)]),
            $rule,
        ]];
    }
}
