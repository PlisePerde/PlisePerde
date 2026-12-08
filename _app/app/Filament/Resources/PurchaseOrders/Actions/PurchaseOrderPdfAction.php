<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Actions;

use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Purchasing\PurchaseOrderDocument;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads the order as the supplier gets it; it carries prices, so it needs view_costs (SAT-33).
 */
final class PurchaseOrderPdfAction
{
    public static function make(): Action
    {
        return Action::make('purchasePdf')
            ->label(__('admin_operations.purchase.pdf'))
            ->visible(static fn (PurchaseOrder $record): bool => self::allowed($record))
            ->action(static function (PurchaseOrder $record): StreamedResponse {
                abort_unless(self::allowed($record), 403);
                $pdf = app(PurchaseOrderDocument::class)->pdf($record->public_id);

                return response()->streamDownload(static function () use ($pdf): void {
                    echo $pdf;
                }, $record->po_number.'.pdf', ['Content-Type' => 'application/pdf']);
            });
    }

    private static function allowed(PurchaseOrder $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('view_costs') && $user->can('view', $record);
    }
}
