<?php

declare(strict_types=1);

namespace App\Exceptions\Invoicing;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

/**
 * An invoice step that cannot proceed; the outbox retries the cases that can heal by themselves. Messages never carry
 * personal data: they end up in `invoices.last_error`, the outbox and the log.
 */
final class InvoiceException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'invoice';

    public static function saleNotIssued(string $orderPublicId): self
    {
        return self::because('sale_not_issued', "Order {$orderPublicId} has no issued sale document yet; the credit document waits.");
    }

    public static function providerFailed(string $error): self
    {
        return self::because('provider_failed', 'The integrator did not issue the document: '.$error, ['error' => $error]);
    }

    public static function notManual(): self
    {
        return self::because('not_manual', 'Only a pending manual document can be marked as issued by hand.');
    }

    public static function pdfNotReady(): self
    {
        return self::because('pdf_not_ready', 'The integrator has not prepared the PDF yet.');
    }

    public static function requestIncomplete(string $reason): self
    {
        return self::because('request_incomplete', 'The order cannot be turned into a document automatically: '.$reason, ['reason' => $reason]);
    }

    public static function integrator(string $message): self
    {
        return self::because('integrator', $message, ['message' => $message]);
    }

    public static function providerMismatch(): self
    {
        return self::because('provider_mismatch', 'The document was not issued through the integrator that is configured now.');
    }

    public static function notCancelled(): self
    {
        return self::because('not_cancelled', 'Only a cancelled sale document can be replaced by a new one.');
    }

    public static function replacementExists(): self
    {
        return self::because('replacement_exists', 'A new sale document has already been issued in place of this one.');
    }
}
