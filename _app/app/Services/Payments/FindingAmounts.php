<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Data\Payments\PaymentFinding;
use App\Models\ReconciliationFinding;
use App\Services\Localization\MoneyFormatter;
use Illuminate\Support\Facades\DB;

/**
 * The two figures of a payment finding as money. Findings store minor units; the currency is that of the order, else of the
 * payment attempt the finding is about. A figure whose currency cannot be told is marked as minor units, never shown as money.
 */
final readonly class FindingAmounts
{
    public function __construct(private MoneyFormatter $money) {}

    public function pair(ReconciliationFinding $finding): string
    {
        $currency = $this->currencyOf($finding);

        return $this->write($finding->expected_value, $currency).' / '.$this->write($finding->actual_value, $currency);
    }

    public function difference(ReconciliationFinding $finding): ?string
    {
        if ($finding->expected_value === null || $finding->actual_value === null) {
            return null;
        }

        return (string) __('finding_amounts.difference', ['amount' => $this->write($finding->actual_value - $finding->expected_value, $this->currencyOf($finding))]);
    }

    private function write(?int $minor, ?string $currency): string
    {
        if ($minor === null) {
            return '—';
        }

        return $currency === null ? (string) __('finding_amounts.minor_units', ['amount' => $minor]) : $this->money->formatMinor($minor, $currency, app()->getLocale());
    }

    private function currencyOf(ReconciliationFinding $finding): ?string
    {
        if ($finding->order !== null) {
            return (string) $finding->order->currency_code;
        }

        if (! str_starts_with($finding->subject_key, PaymentFinding::ATTEMPT_SUBJECT)) {
            return null;
        }

        $currency = DB::table('payment_attempts')->where('id', (int) substr($finding->subject_key, strlen(PaymentFinding::ATTEMPT_SUBJECT)))->value('currency_code');

        return is_string($currency) ? $currency : null;
    }
}
