<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\InstallmentProvider;
use App\Data\Payments\InstallmentOption;
use App\Services\Localization\MoneyFormatter;
use App\Settings\PaymentSettings;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Shows the card provider's instalment options (ODM-22…ODM-24). Nothing is typed in the shop: counts, amounts and fees are the
 * provider's, kept for `payments.installment_cache_minutes`. "At the cash price" is said only for an option whose fee is 0. When the
 * provider is not set up or does not answer, there is no table and no instalment text at all.
 */
final readonly class InstallmentTable
{
    public function __construct(private PaymentSettings $settings, private MoneyFormatter $formatter) {}

    /**
     * @return list<InstallmentOption>
     */
    public function options(int $amountMinor, string $currencyCode): array
    {
        $provider = $this->provider();

        if (! $provider instanceof InstallmentProvider) {
            return [];
        }

        // An answer belongs to the provider that gave it: changing the card provider never shows the old one's table.
        $key = 'installments:'.hash('xxh64', $provider::class).':'.$currencyCode.':'.$amountMinor;

        $cached = Cache::get($key);

        if (is_array($cached)) {
            return array_values(array_filter(array_map(static fn (mixed $row): ?InstallmentOption => is_array($row) ? InstallmentOption::fromArray($row) : null, $cached)));
        }

        try {
            $options = $provider->options($amountMinor, $currencyCode);
        } catch (Throwable $exception) {
            report($exception);

            return [];
        }

        Cache::put($key, array_map(static fn (InstallmentOption $option): array => $option->toArray(), $options), now()->addMinutes($this->settings->installment_cache_minutes));

        return $options;
    }

    /**
     * The product-page note: the highest instalment count with no fee (ODM-24); null when the display is off or no such option exists.
     */
    public function productNote(int $amountMinor, string $currencyCode, int $exponent, string $locale): ?string
    {
        if ($this->settings->installment_display_enabled !== true) {
            return null;
        }

        $best = null;

        foreach ($this->options($amountMinor, $currencyCode) as $option) {
            if ($option->count > 1 && $option->totalMinor <= $amountMinor && ($best === null || $option->count > $best->count)) {
                $best = $option;
            }
        }

        return $best === null ? null : $this->line($best, $amountMinor, $currencyCode, $exponent, $locale);
    }

    /**
     * One option as text (ODM-23): the fee-free line says so, a line with a fee shows the total and the fee.
     */
    public function line(InstallmentOption $option, int $cashMinor, string $currencyCode, int $exponent, string $locale): string
    {
        $money = fn (int $minor): string => $this->formatter->format(Money::ofMinor($minor, $currencyCode, $exponent), $locale);

        $fee = max(0, $option->totalMinor - $cashMinor);

        if ($fee === 0) {
            return (string) __('installments.free', ['count' => $option->count, 'amount' => $money($option->installmentAmountMinor)], $locale);
        }

        return (string) __('installments.with_fee', ['count' => $option->count, 'amount' => $money($option->installmentAmountMinor), 'total' => $money($option->totalMinor), 'fee' => $money($fee)], $locale);
    }

    private function provider(): ?InstallmentProvider
    {
        return app()->bound(InstallmentProvider::class) ? app(InstallmentProvider::class) : null;
    }
}
