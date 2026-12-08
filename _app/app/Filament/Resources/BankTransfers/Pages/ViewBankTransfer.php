<?php

declare(strict_types=1);

namespace App\Filament\Resources\BankTransfers\Pages;

use App\Filament\Concerns\AuditsPageView;
use App\Filament\Resources\BankTransfers\BankTransferResource;
use App\Models\BankTransferPayment;
use App\Services\Payments\BankTransferPayer;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * One bank transfer on its own page, addressed by `public_id` (RA-013). It carries the same payer columns as the queue,
 * so the infolist hides personal data on the server exactly like the list does.
 */
final class ViewBankTransfer extends ViewRecord
{
    use AuditsPageView;

    #[\Override]
    protected static string $resource = BankTransferResource::class;

    protected function auditLogName(): string
    {
        return 'payment';
    }

    #[\Override]
    protected function resolveRecord(int|string $key): Model
    {
        $query = BankTransferPayer::select(BankTransferPayment::query())->with('order:id,public_id,order_number');
        $query->getQuery()->where('bank_transfer_payments.public_id', (string) $key);
        $record = $query->first();

        abort_if($record === null, 404);

        return $record;
    }
}
