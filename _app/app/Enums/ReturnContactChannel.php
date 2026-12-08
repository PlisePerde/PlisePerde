<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How the customer wants to be reached about a return (`returns.contact_channel`).
 */
enum ReturnContactChannel: string
{
    case Email = 'email';
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';
}
