<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

/**
 * iyzico. Its developer documentation (docs.iyzico.com, full index read on 27.11.2026) covers payments only: no page or
 * endpoint for cutting an e-archive or e-invoice exists there (docs/02-architecture/integrations.md §2.5).
 */
final readonly class IyzicoEInvoiceProvider extends UndocumentedEInvoiceProvider
{
    public function key(): string
    {
        return 'iyzico';
    }

    protected function reason(): string
    {
        return 'iyzico e-Arşiv driver is not available: docs.iyzico.com documents no invoice API, only payments.';
    }
}
