<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Iyzico = 'iyzico';
    case Paytr = 'paytr';
    case BankTransfer = 'bank_transfer';
    case CashOnDelivery = 'cash_on_delivery';

    public function isCard(): bool
    {
        return $this === self::Iyzico || $this === self::Paytr;
    }
}
