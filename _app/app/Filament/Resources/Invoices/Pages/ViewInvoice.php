<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Concerns\ReloadsRecordAfterAction;
use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Resources\Pages\ViewRecord;

final class ViewInvoice extends ViewRecord
{
    use ReloadsRecordAfterAction;

    #[\Override]
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return InvoiceResource::documentActions();
    }
}
