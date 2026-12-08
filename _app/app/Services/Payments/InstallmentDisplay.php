<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Data\Payments\InstallmentLine;
use App\Data\Payments\InstallmentOption;
use App\Settings\PaymentSettings;

/**
 * What the shop shows about instalments (ODM-22…ODM-24, Q-64): the customer carries the provider's fee and sees it as its own
 * figure next to the instalment amount and the total. "At cash price" is allowed only for a zero fee. The product page badge is
 * shown only when `payments.installment_display_enabled` is on, and comes from the highest fee-free instalment count.
 */
final readonly class InstallmentDisplay
{
    private const int MIN_INSTALLMENTS = 2;

    public function __construct(private PaymentSettings $settings) {}

    /**
     * @param  list<InstallmentOption>  $options  the provider's answer for the card
     * @return list<InstallmentLine> by instalment count; options that would charge less than the order or are not instalments are dropped
     */
    public function lines(int $orderTotalMinor, array $options): array
    {
        $lines = [];

        foreach ($options as $option) {
            if ($option->count < self::MIN_INSTALLMENTS || $option->totalMinor < $orderTotalMinor) {
                continue;
            }

            $lines[$option->count] = new InstallmentLine($option->count, $option->installmentAmountMinor, $option->totalMinor, $option->totalMinor - $orderTotalMinor);
        }

        ksort($lines);

        return array_values($lines);
    }

    /**
     * @param  list<InstallmentOption>  $options
     */
    public function badge(int $orderTotalMinor, array $options): ?InstallmentLine
    {
        if ($this->settings->installment_display_enabled !== true) {
            return null;
        }

        $badge = null;

        foreach ($this->lines($orderTotalMinor, $options) as $line) {
            $badge = $line->atCashPrice() ? $line : $badge;
        }

        return $badge;
    }
}
