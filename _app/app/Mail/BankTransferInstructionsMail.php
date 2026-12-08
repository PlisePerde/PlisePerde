<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * Where and how much to transfer for a bank-transfer order, sent when the order is placed (transactional, IYS-03). The account is the
 * snapshot taken for this order, so a later change of the shop's accounts never alters what the customer was told.
 */
final class BankTransferInstructionsMail extends BankTransferMail
{
    protected function subjectLine(string $locale): string
    {
        return __('mail.bank_transfer.subject', ['number' => $this->order->order_number], $locale);
    }

    /**
     * @return array{html: view-string, text: view-string}
     */
    protected function templates(): array
    {
        return ['html' => 'mail.bank-transfer', 'text' => 'mail.bank-transfer-text'];
    }
}
