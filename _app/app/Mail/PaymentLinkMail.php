<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * The card payment page of an order that still waits for its payment, sent by staff on request (ODM-18). Transactional.
 */
final class PaymentLinkMail extends CustomerNoticeMail
{
    protected function textGroup(): string
    {
        return 'payment_link';
    }
}
