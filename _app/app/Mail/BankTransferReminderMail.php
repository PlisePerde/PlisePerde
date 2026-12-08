<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * Reminder that a bank-transfer order is still unpaid (OTM-50; transactional, IYS-03: no offer, no promotion). It repeats the
 * account snapshot of the order, so the customer is told the same account as in the first mail.
 */
final class BankTransferReminderMail extends BankTransferMail
{
    protected function subjectLine(string $locale): string
    {
        return __('automation_mail.bank_transfer_reminder.subject', ['number' => $this->order->order_number], $locale);
    }

    /**
     * @return array{html: view-string, text: view-string}
     */
    protected function templates(): array
    {
        return ['html' => 'mail.bank-transfer-reminder', 'text' => 'mail.bank-transfer-reminder-text'];
    }
}
