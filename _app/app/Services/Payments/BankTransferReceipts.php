<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\TeamEventAlerts;
use App\Services\Security\ImageReencoder;
use App\Services\Security\OfficeUploadGuard;
use App\Settings\PaymentSettings;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use stdClass;

/**
 * The customer side of a bank transfer (ODM-30): "I paid" with or without a receipt. A receipt (PDF, JPG, PNG) is checked by size and by
 * its real content, images are re-encoded so location data and embedded payloads are gone, a PDF is kept only without script, launch or embedded-file actions (OfficeUploadGuard), and the file lives on the private disk under
 * its order. Either action moves the transfer to `transfer_received`; only an operator approves it (ODM-31).
 */
final readonly class BankTransferReceipts
{
    private const string PDF_SIGNATURE = '%PDF-';

    private const array IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private BankTransferPayments $transfers, private ImageReencoder $images, private OfficeUploadGuard $documents, private PaymentSettings $settings, private AuditLogger $audit, private TeamEventAlerts $teamAlerts) {}

    /**
     * "I made the payment": no file, the transfer waits for an operator.
     *
     * @throws PaymentNotAllowedException
     */
    public function declarePaid(Order $order): void
    {
        $payment = $this->openPayment($order);

        $wasWaiting = $payment->status === 'transfer_received';

        if (! $wasWaiting && ! $this->transfers->markReceived((int) $payment->id)) {
            throw PaymentNotAllowedException::noOpenTransfer();
        }

        if (! $wasWaiting) {
            $this->teamAlerts->bankTransferDeclared($order);
        }

        $this->audit->record('payment', 'transfer_declared', 'Customer declared a bank transfer', ['order' => $order->public_id], $order);
    }

    /**
     * @throws PaymentNotAllowedException
     */
    public function upload(Order $order, UploadedFile $file, string $via = 'storefront', ?int $userId = null, ?string $note = null): void
    {
        $payment = $this->openPayment($order);
        $max = config()->integer('bank_transfer.max_receipts_per_payment');

        if (DB::table('bank_transfer_receipts')->where('bank_transfer_payment_id', $payment->id)->count() >= $max) {
            throw PaymentNotAllowedException::tooManyReceipts($max);
        }

        $stored = $this->store($order, $file);

        $wasWaiting = $payment->status === 'transfer_received';

        if (! $wasWaiting && ! $this->transfers->markReceived((int) $payment->id)) {
            Storage::disk('local')->delete($stored['path']);

            throw PaymentNotAllowedException::noOpenTransfer();
        }

        DB::table('bank_transfer_receipts')->insert([
            'bank_transfer_payment_id' => $payment->id, 'uploaded_via' => $via, 'path' => $stored['path'], 'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime' => $stored['mime'], 'size_kb' => $stored['size_kb'], 'content_sha256' => $stored['sha256'], 'uploaded_by_user_id' => $userId, 'uploaded_at' => now(), 'note' => $note,
        ]);
        if (! $wasWaiting) {
            $this->teamAlerts->bankTransferDeclared($order);
        }

        $this->audit->record('payment', 'receipt_uploaded', 'Bank transfer receipt uploaded', ['order' => $order->public_id, 'via' => $via], $order);
    }

    /**
     * @throws PaymentNotAllowedException
     */
    private function openPayment(Order $order): stdClass
    {
        $payment = DB::table('bank_transfer_payments')->where('order_id', $order->id)->whereIn('status', ['awaiting_transfer', 'transfer_received', 'rejected'])->orderByDesc('id')->first();

        if (! $payment instanceof stdClass) {
            throw PaymentNotAllowedException::noOpenTransfer();
        }

        return $payment;
    }

    /**
     * @return array{path: string, mime: string, size_kb: int, sha256: string}
     */
    private function store(Order $order, UploadedFile $file): array
    {
        $contents = (string) file_get_contents((string) $file->getRealPath());

        if (strlen($contents) > $this->settings->receipt_max_kilobytes * 1024) {
            throw PaymentNotAllowedException::receiptUnreadable();
        }

        // Hashed before an image is re-encoded, so the fingerprint stays the customer's file whatever the encoder does.
        $sha256 = hash('sha256', $contents);
        $mime = (string) new finfo(FILEINFO_MIME_TYPE)->buffer($contents);

        if (in_array($mime, self::IMAGE_MIMES, true)) {
            try {
                $contents = $this->images->toWebp($contents);
            } catch (InvalidArgumentException) {
                throw PaymentNotAllowedException::receiptUnreadable();
            }

            $mime = 'image/webp';
            $extension = 'webp';
        } elseif ($mime === 'application/pdf' && str_starts_with($contents, self::PDF_SIGNATURE) && $this->documents->accepts('pdf', $contents)) {
            $extension = 'pdf';
        } else {
            throw PaymentNotAllowedException::receiptUnreadable();
        }

        $path = config()->string('bank_transfer.receipt_folder').'/'.$order->public_id.'/'.Str::uuid().'.'.$extension;
        Storage::disk('local')->put($path, $contents);

        return ['path' => $path, 'mime' => $mime, 'size_kb' => (int) ceil(strlen($contents) / 1024), 'sha256' => $sha256];
    }

    /**
     * The newest transfer record of an order as the customer sees it, or null when there is none.
     *
     * @return array{status: string, decision_note: string|null}|null
     */
    public function latestState(int $orderId): ?array
    {
        $payment = DB::table('bank_transfer_payments')->where('order_id', $orderId)->orderByDesc('id')->first(['status', 'decision_note']);

        return $payment === null ? null : ['status' => (string) $payment->status, 'decision_note' => $payment->decision_note === null ? null : (string) $payment->decision_note];
    }
}
