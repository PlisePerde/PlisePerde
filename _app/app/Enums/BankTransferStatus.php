<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a bank-transfer payment stands (`bank_transfer_payments.status`, ODM-30 to ODM-34).
 */
enum BankTransferStatus: string
{
    case AwaitingTransfer = 'awaiting_transfer';
    case TransferReceived = 'transfer_received';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';

    /**
     * Still waiting on the customer or on the reviewer: the order's stock stays reserved.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::AwaitingTransfer, self::TransferReceived], true);
    }
}
