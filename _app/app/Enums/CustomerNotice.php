<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * The kinds of short transactional notices sent by LegalNoticeMail.
 */
enum CustomerNotice: string
{
    use ListsValues;

    case CannotFulfil = 'cannot_fulfil';
    case ErasureWaiting = 'erasure_waiting';
    case PrivacyRequestRejected = 'privacy_request_rejected';
    case PrivacyRequestAnswered = 'privacy_request_answered';
    case PrivacyRequestRefused = 'privacy_request_refused';
}
