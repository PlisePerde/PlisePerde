<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\BankTransferPayment;
use App\Models\BankTransferReceipt;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Payments\ReceiptViewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * `/{admin}/bank-transfer-receipt/{publicId}/?n=…`: one receipt of a bank transfer opened in the browser (PDF or picture), behind
 * the admin panel's authentication and a short signature. The permission is checked again and every opening is audited.
 */
final readonly class BankTransferReceiptController
{
    public function __construct(private ReceiptViewer $viewer, private AuditLogger $audit) {}

    public function __invoke(Request $request, string $publicId): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        $payment = BankTransferPayment::query()->where('public_id', $publicId)->first();
        abort_if(! $payment instanceof BankTransferPayment, 404);
        $viewer = $request->user();
        abort_unless($viewer instanceof User && $this->viewer->mayView($viewer), 403);
        $receipt = BankTransferReceipt::query()->stored()->where('bank_transfer_payment_id', $payment->id)->whereKey($request->integer('n'))->first();
        abort_if($receipt === null || ! Storage::disk('local')->exists((string) $receipt->path), 404);
        $this->audit->record('payment', 'receipt_viewed', 'Bank transfer receipt viewed', ['receipt' => $receipt->id, 'payment' => $payment->id], $payment, $viewer);

        return Storage::disk('local')->response((string) $receipt->path, (string) $receipt->original_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'], 'inline');
    }
}
