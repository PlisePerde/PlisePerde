<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\HostedCheckoutProvider;
use App\Contracts\PaymentProvider;
use App\Data\Payments\CallbackOutcome;
use App\Data\Payments\PaymentFinding;
use App\Data\Payments\ProviderCharge;
use App\Enums\PaymentOutcome;
use App\Models\Order;
use App\Services\Notifications\PaymentNotices;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\DB;
use stdClass;
use Throwable;

/**
 * Resolves attempts whose result never arrived by asking the provider (SPY-04, ODM-10, ODM-17): API attempts that are `unknown` or
 * stuck in `processing`, and hosted forms whose result never came back (`requires_action` past its session, or parked `unknown`).
 * A found capture goes through the same settle path as a notification, so the order is placed exactly once.
 *
 * A provider that has no record of the payment after `payments.unknown_max_attempts` questions is a definite answer: the attempt is
 * failed (`not_found_at_provider`) and a late verified capture can still settle it. A result that stays unknown after the same
 * limit is never assumed: it goes to the operator review queue and stays unknown.
 */
final readonly class UnknownPaymentReconciler
{
    public const string NOT_FOUND_AT_PROVIDER = 'not_found_at_provider';

    public function __construct(
        private OrderPayments $payments,
        private HostedPayments $hosted,
        private PaymentSettings $settings,
        private PaymentFindings $findings,
        private OperationLease $leases,
    ) {}

    /**
     * @param  array<string, PaymentProvider>  $providers  keyed by provider code
     * @param  array<string, HostedCheckoutProvider>  $hostedProviders  keyed by provider code
     * @return int number of attempts that reached a final state
     */
    public function reconcile(array $providers, array $hostedProviders = []): int
    {
        $resolved = 0;
        $cutoff = now()->subMinutes($this->settings->reconcile_unknown_minutes);
        $attempts = DB::table('payment_attempts')
            ->where(static fn ($query) => $query
                ->where(static fn ($stuck) => $stuck->whereIn('status', ['unknown', 'processing'])->where('updated_at', '<=', $cutoff))
                ->orWhere(static fn ($silent) => $silent->where('status', 'requires_action')->whereIn('provider', array_keys($hostedProviders))->whereNotNull('expires_at')->where('expires_at', '<=', $cutoff)->where('updated_at', '<=', $cutoff)))
            ->orderBy('id')->get();

        foreach ($attempts as $attempt) {
            $operation = DB::table('payment_operations')->where('payment_attempt_id', $attempt->id)->where('kind', 'capture')->orderByDesc('id')->first();

            if ($operation === null || (! isset($providers[$attempt->provider]) && ! isset($hostedProviders[$attempt->provider]))) {
                continue;
            }

            $lease = $this->leases->claim((int) $operation->id);

            if ($lease === null) {
                continue;
            }

            try {
                $resolved += isset($providers[$attempt->provider])
                    ? $this->askApi($providers[$attempt->provider], $attempt, $operation)
                    : $this->askHosted($hostedProviders[$attempt->provider], $attempt, $operation);
            } catch (Throwable $exception) {
                // One unreachable lookup must not stop the other attempts of this round (RD-S3-011); it is asked again next time.
                report($exception);
                $this->unresolved($attempt, $operation);
            } finally {
                $this->leases->release((int) $operation->id, $lease);
            }
        }

        return $resolved;
    }

    private function askApi(PaymentProvider $provider, stdClass $attempt, stdClass $operation): int
    {
        $charge = $provider->findByConversation((string) $attempt->provider_conversation_key);

        if (! $charge instanceof ProviderCharge) {
            return $this->notFound($attempt, $operation);
        }

        $outcome = $this->payments->settle(Order::query()->findOrFail((int) $attempt->order_id), (int) $attempt->id, (int) $operation->id, $provider, $charge, 'reconciliation');

        if ($outcome === PaymentOutcome::Unknown) {
            $this->unresolved($attempt, $operation);

            return 0;
        }

        $this->tellFailure($outcome, $attempt);

        return 1;
    }

    private function askHosted(HostedCheckoutProvider $provider, stdClass $attempt, stdClass $operation): int
    {
        $result = $provider->lookup((string) $attempt->provider_conversation_key);

        if (! $result instanceof CallbackOutcome) {
            return $this->notFound($attempt, $operation);
        }

        $outcome = $this->hosted->complete($result, 'reconciliation');

        if (! $outcome instanceof PaymentOutcome || $outcome === PaymentOutcome::Unknown) {
            $this->unresolved($attempt, $operation);

            return 0;
        }

        // A hosted form's refusal is told inside `HostedPayments::complete`, the one place every notification path passes.
        return 1;
    }

    /**
     * @return int 1 when the attempt was closed as failed
     */
    private function notFound(stdClass $attempt, stdClass $operation): int
    {
        if ($this->count($operation) <= $this->settings->unknown_max_attempts) {
            return 0;
        }

        $now = now();
        DB::table('payment_attempts')->where('id', $attempt->id)->whereIn('status', ['unknown', 'processing', 'requires_action'])->update(['status' => 'failed', 'failure_code' => self::NOT_FOUND_AT_PROVIDER, 'updated_at' => $now]);
        DB::table('payment_operations')->where('id', $operation->id)->whereIn('status', ['pending', 'processing', 'unknown'])->update(['status' => 'failed', 'resolved_at' => $now, 'last_error_code' => self::NOT_FOUND_AT_PROVIDER, 'updated_at' => $now]);
        $this->tellFailure(PaymentOutcome::Declined, $attempt);

        return 1;
    }

    /**
     * The customer waited on "your payment is being checked" (payments design 6): a result that is a failure is told by e-mail,
     * a success is told by the confirmation the settle path already sends.
     */
    private function tellFailure(PaymentOutcome $outcome, stdClass $attempt): void
    {
        if ($outcome === PaymentOutcome::Declined) {
            app(PaymentNotices::class)->publish(PaymentNotices::PAYMENT_FAILED, Order::query()->findOrFail((int) $attempt->order_id));
        }
    }

    private function unresolved(stdClass $attempt, stdClass $operation): void
    {
        if ($this->count($operation) > $this->settings->unknown_max_attempts) {
            $this->findings->report(new PaymentFinding(PaymentFinding::UNRESOLVED_OPERATION, 'attempt:'.$attempt->id, PaymentFinding::detail('attempt_unknown', ['provider' => PaymentFinding::providerName($attempt->provider), 'count' => $this->settings->unknown_max_attempts]), (int) $attempt->amount_minor));
        }
    }

    private function count(stdClass $operation): int
    {
        DB::table('payment_operations')->where('id', $operation->id)->increment('attempt_count', 1, ['updated_at' => now()]);

        return (int) DB::table('payment_operations')->where('id', $operation->id)->value('attempt_count');
    }
}
