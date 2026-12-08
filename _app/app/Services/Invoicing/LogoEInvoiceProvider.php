<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

/**
 * Logo İşbaşı. Its developer portal (developers.isbasi.com) answers only after a sign-in with an İşbaşı account, and no
 * API reference is published outside it, so not one call could be verified (docs/02-architecture/integrations.md §2.5).
 */
final readonly class LogoEInvoiceProvider extends UndocumentedEInvoiceProvider
{
    public function key(): string
    {
        return 'logo';
    }

    protected function reason(): string
    {
        return 'Logo İşbaşı driver is not available: the official API documentation is only readable after signing in to developers.isbasi.com, so no call could be verified.';
    }
}
