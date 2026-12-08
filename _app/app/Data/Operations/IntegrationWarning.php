<?php

declare(strict_types=1);

namespace App\Data\Operations;

/**
 * One line of the panel's integration warning strip; `area` names the settings screen that fixes it.
 */
final readonly class IntegrationWarning
{
    public const string PAYMENTS = 'payments';

    public const string MESSAGING = 'messaging';

    public const string E_INVOICE = 'e_invoice';

    public function __construct(public string $area, public string $message) {}
}
