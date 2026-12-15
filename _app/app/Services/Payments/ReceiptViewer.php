<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\BankTransferPayment;
use App\Models\BankTransferReceipt;
use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Opens a bank transfer receipt in the browser for whoever decides on transfers. The address is signed and short-lived, the file
 * itself stays on the private disk and every opening is audited by the controller that serves it.
 */
final readonly class ReceiptViewer
{
    public const string ROUTE = 'filament.admin.bank-transfers.receipt';

    public function mayView(?User $actor): bool
    {
        return $actor instanceof User && $actor->can('approve_bank_transfer');
    }

    public function url(?User $actor, BankTransferPayment $payment, BankTransferReceipt $receipt): ?string
    {
        if (! $this->mayView($actor) || str_starts_with((string) $receipt->path, BankTransferReceipt::ERASED_PATH_PREFIX) || $payment->public_id === null) {
            return null;
        }

        return URL::temporarySignedRoute(self::ROUTE, now()->addMinutes(config()->integer('panel_limits.bank_transfer.receipt_url_minutes')), ['publicId' => $payment->public_id, 'n' => $receipt->id]);
    }
}
