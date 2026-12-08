<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Models\Invoice;

/**
 * The address of the integrator's own panel for a document (N-02), taken from the driver's entry in `invoicing.panels`. A driver
 * without an entry, a manual document and an address that is not https have no link.
 */
final readonly class InvoicePanelLink
{
    public function for(Invoice $invoice): ?string
    {
        $template = config('invoicing.panels.'.$invoice->provider);

        if (! is_string($template) || $invoice->provider_document_id === null) {
            return null;
        }

        $url = str_replace('{scope}', rawurlencode((string) $invoice->provider_scope), $template);

        return str_starts_with($url, 'https://') ? $url : null;
    }
}
