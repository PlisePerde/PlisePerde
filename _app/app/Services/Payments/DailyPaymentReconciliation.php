<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Data\Payments\PaymentFinding;
use App\Services\Payments\Reconciliation\OrderTotalsCheck;
use App\Services\Payments\Reconciliation\PaymentEffectsCheck;
use App\Services\Payments\Reconciliation\ProviderSettlementCheck;
use App\Services\Payments\Reconciliation\ReconciliationCheck;
use App\Services\Payments\Reconciliation\RefundCapacityCheck;
use Throwable;

/**
 * The daily payment reconciliation (ODM-48): every check writes its run and each new difference as a finding (SSY-09). A check
 * that breaks is marked failed and the others still run.
 */
final readonly class DailyPaymentReconciliation
{
    public function __construct(
        private PaymentFindings $findings,
        private PaymentEffectsCheck $effects,
        private RefundCapacityCheck $refunds,
        private ProviderSettlementCheck $settlement,
        private OrderTotalsCheck $totals,
    ) {}

    /**
     * @return array<string, int|null> check key => new findings, null when the check itself failed
     */
    public function run(): array
    {
        $results = [];

        foreach ([$this->effects, $this->refunds, $this->settlement, $this->totals] as $check) {
            $results[$check->key()] = $this->runCheck($check);
        }

        return $results;
    }

    private function runCheck(ReconciliationCheck $check): ?int
    {
        $runId = $this->findings->startRun($check->key());

        try {
            $result = $check->differences();
            $new = count(array_filter($result['findings'], fn (PaymentFinding $finding): bool => $this->findings->addToRun($runId, $finding)));
            $this->findings->finishRun($runId, $result['checked'], count($result['findings']));

            return $new;
        } catch (Throwable $exception) {
            report($exception);
            $this->findings->failRun($runId);

            return null;
        }
    }
}
