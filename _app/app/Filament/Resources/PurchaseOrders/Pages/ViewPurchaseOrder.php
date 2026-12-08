<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

final class ViewPurchaseOrder extends ViewRecord
{
    #[\Override]
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        // A step moves the record on, so the page reloads it and shows the next steps. The hook must return nothing:
        // a returned value would replace the action's own result and swallow the PDF download.
        return array_map(fn (Action $action): Action => $action->after(function (): void {
            $this->getRecord()->refresh();
        }), PurchaseOrderResource::stepActions());
    }
}
