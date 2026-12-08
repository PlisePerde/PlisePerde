<?php

declare(strict_types=1);

namespace App\Services\Payments\Reconciliation;

use App\Contracts\HostedCheckoutProvider;
use App\Contracts\PaymentProvider;
use App\Data\Payments\CallbackOutcome;
use App\Data\Payments\PaymentFinding;
use App\Data\Payments\ProviderCharge;
use App\Services\Payments\PaymentProviders;
use Illuminate\Support\Facades\DB;
use stdClass;
use Throwable;

/**
 * Asks the providers about the card payments closed in the last two days and compares what they report with what we recorded:
 * payment status, amount and currency (ODM-48). A provider that cannot answer is reported to the error log and the payment is
 * asked about again by the next run; nothing is corrected here.
 */
final readonly class ProviderSettlementCheck implements ReconciliationCheck
{
    private const int LOOKBACK_HOURS = 48;

    public function __construct(private PaymentProviders $providers) {}

    public function key(): string
    {
        return PaymentFinding::PSP_SETTLEMENT;
    }

    public function differences(): array
    {
        $api = $this->providers->all();
        $hosted = $this->providers->hosted();
        $attempts = DB::table('payment_attempts')->whereIn('status', ['succeeded', 'failed'])->whereIn('provider', [...array_keys($api), ...array_keys($hosted)])
            ->where('updated_at', '>=', now()->subHours(self::LOOKBACK_HOURS))->orderBy('id')->get();
        $findings = [];

        foreach ($attempts as $attempt) {
            try {
                $reported = isset($api[$attempt->provider]) ? $this->askApi($api[$attempt->provider], $attempt) : $this->askHosted($hosted[$attempt->provider], $attempt);
            } catch (Throwable $exception) {
                report($exception);

                continue;
            }

            if ($reported === null) {
                // No record at the provider only matters for a payment we count as collected.
                if ($attempt->status === 'succeeded') {
                    $findings[] = new PaymentFinding($this->key(), 'attempt:'.$attempt->id, PaymentFinding::detail('provider_missing', ['provider' => PaymentFinding::providerName($attempt->provider)]), (int) $attempt->amount_minor);
                }

                continue;
            }

            $expected = (int) $attempt->amount_minor + (int) $attempt->installment_fee_minor;

            if ($reported['paid'] !== ($attempt->status === 'succeeded')) {
                $findings[] = new PaymentFinding($this->key(), 'attempt:'.$attempt->id, $this->statusDetail($attempt, $reported['paid']), $expected, $reported['amount']);
            } elseif ($reported['paid'] && ($reported['amount'] !== $expected || ($reported['currency'] !== null && $reported['currency'] !== $attempt->currency_code))) {
                $findings[] = new PaymentFinding($this->key(), 'attempt:'.$attempt->id, PaymentFinding::detail('provider_amount', ['provider' => PaymentFinding::providerName($attempt->provider), 'received' => $reported['currency'] ?? $attempt->currency_code, 'expected' => $attempt->currency_code]), $expected, $reported['amount']);
            }
        }

        return ['checked' => $attempts->count(), 'findings' => $findings];
    }

    private function statusDetail(stdClass $attempt, bool $paid): string
    {
        $replace = ['provider' => PaymentFinding::providerName($attempt->provider), 'status' => (string) __('order_payments.attempt_statuses.'.$attempt->status, [], 'tr')];

        return $paid ? PaymentFinding::detail('provider_paid', $replace) : PaymentFinding::detail('provider_not_paid', $replace);
    }

    /**
     * @return array{paid: bool, amount: int, currency: string|null}|null
     */
    private function askApi(PaymentProvider $provider, stdClass $attempt): ?array
    {
        $charge = $provider->findByConversation((string) $attempt->provider_conversation_key);

        return $charge instanceof ProviderCharge ? ['paid' => $charge->isCaptured(), 'amount' => $charge->amountMinor, 'currency' => $charge->currencyCode] : null;
    }

    /**
     * @return array{paid: bool, amount: int, currency: string|null}|null
     */
    private function askHosted(HostedCheckoutProvider $provider, stdClass $attempt): ?array
    {
        $result = $provider->lookup((string) $attempt->provider_conversation_key);

        return $result instanceof CallbackOutcome ? ['paid' => $result->paid, 'amount' => $result->amountMinor, 'currency' => $result->currencyCode] : null;
    }
}
