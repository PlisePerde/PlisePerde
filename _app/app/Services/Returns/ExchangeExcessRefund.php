<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Contracts\PaymentProvider;
use App\Exceptions\Returns\ReturnRequestException;

/**
 * Pays back, from the panel, the unused credit of an exchange to the card that paid the original order (IAD-57). The amount is
 * only what the return still has pending, so pressing it twice never refunds twice; the capture limit in RefundService is the
 * final guard (SPY-10).
 */
final readonly class ExchangeExcessRefund
{
    public function __construct(private ReturnRefunds $refunds, private ReturnCardProvider $providers) {}

    /**
     * Whether the action makes sense for this return: an exchange with credit left and a payment that an API driver can refund.
     */
    public function isOpen(string $returnPublicId): bool
    {
        return $this->refunds->pendingExchangeExcess($returnPublicId) > 0 && $this->providers->for($returnPublicId) instanceof PaymentProvider;
    }

    /**
     * @return string public id of the refund
     *
     * @throws ReturnRequestException
     */
    public function handle(string $returnPublicId, ?int $actorId): string
    {
        $key = $this->refunds->exchangeExcessKey($returnPublicId);
        $pending = $this->refunds->pendingExchangeExcess($returnPublicId);

        if ($pending === 0) {
            throw ReturnRequestException::noExcessToRefund();
        }

        $provider = $this->providers->for($returnPublicId);

        if (! $provider instanceof PaymentProvider) {
            throw ReturnRequestException::cardProviderUnavailable();
        }

        return $this->refunds->refundExchangeExcess($returnPublicId, $this->refunds->shareOver($returnPublicId, $pending), $provider, $actorId, $key);
    }
}
