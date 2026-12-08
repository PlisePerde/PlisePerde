<?php

declare(strict_types=1);

namespace App\Exceptions\Returns;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

/**
 * A return request that breaks a rule of docs/03-domain/returns-warranty.md; the message names the rule.
 */
final class ReturnRequestException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'return';

    public static function notYourOrder(): self
    {
        return self::because('not_your_order', "IAD-13: a return can only be opened for the caller's own order.");
    }

    public static function orderNotDelivered(): self
    {
        return self::because('order_not_delivered', 'IAD-12: a return can only be opened for a delivered order.');
    }

    public static function withdrawalNotAllowed(int $orderItemId): self
    {
        return self::because('withdrawal_not_allowed', "IAD-02: line {$orderItemId} is made to measure; withdrawal is not available.");
    }

    public static function reasonNotForLine(int $orderItemId): self
    {
        return self::because('reason_not_for_line', "Reason table: line {$orderItemId} was not made to measure; a wrong size cannot be reported for it.");
    }

    public static function measurementRequired(int $orderItemId): self
    {
        return self::because('measurement_required', "IAD-08: line {$orderItemId} needs the measured width and height.");
    }

    public static function withinTolerance(int $toleranceMm): self
    {
        return self::because('within_tolerance', "IAD-08: the measured size is within the {$toleranceMm} mm production tolerance.", ['tolerance' => $toleranceMm]);
    }

    public static function proofRequired(): self
    {
        return self::because('proof_required', 'IAD-27: the bank receipt of the transfer is required.');
    }

    public static function fileInvalid(): self
    {
        return self::because('file_invalid', 'IAD-16: the file type or size is not accepted.');
    }

    public static function shippingTermsRequired(): self
    {
        return self::because('shipping_terms_required', 'IAD-47: decide the outbound delivery refund of a withdrawal before paying.');
    }

    public static function resellableNotAllowed(): self
    {
        return self::because('resellable_not_allowed', 'IAD-53: made-to-measure goods are never resellable.');
    }

    public static function inspectedSizeInvalid(): self
    {
        return self::because('inspected_size_invalid', 'P-04: the inspected width and height come together and are positive.');
    }

    public static function serviceDecisionNotAllowed(): self
    {
        return self::because('service_decision_not_allowed', 'IAD-41: a service that was not performed is refunded; a performed one needs a note.');
    }

    public static function windowClosed(): self
    {
        return self::because('window_closed', 'IAD-10: the withdrawal period has ended.');
    }

    public static function quantityNotAvailable(int $orderItemId): self
    {
        return self::because('quantity_not_available', "IAD-15: line {$orderItemId} has no returnable quantity left.");
    }

    public static function openRequestExists(int $orderItemId): self
    {
        return self::because('open_request_exists', "IAD-19: line {$orderItemId} already has an open request.");
    }

    public static function descriptionTooShort(int $min): self
    {
        return self::because('description_too_short', "IAD-18: the description needs at least {$min} characters.", ['min' => $min]);
    }

    public static function photoRequired(): self
    {
        return self::because('photo_required', 'IAD-16: this reason needs at least one photo.');
    }

    public static function tooManyPhotos(int $max): self
    {
        return self::because('too_many_photos', "IAD-16: at most {$max} photos are allowed.", ['max' => $max]);
    }

    public static function noItems(): self
    {
        return self::because('no_items', 'Select at least one line.');
    }

    public static function notAllowed(string $from, string $to): self
    {
        return self::because('not_allowed', "A return cannot move from {$from} to {$to}.");
    }

    public static function noteRequired(): self
    {
        return self::because('note_required', 'IAD-24: this decision needs a note.');
    }

    public static function deductionTooHigh(string $ceiling): self
    {
        return self::because('deduction_too_high', 'TD-229: the deduction cannot exceed the value of the returned lines ('.$ceiling.').', ['ceiling' => $ceiling]);
    }

    public static function invalidRefundAccount(): self
    {
        return self::because('invalid_refund_account', 'The IBAN is not valid or the account holder is missing.');
    }

    public static function exchangeNotAllowed(string $status): self
    {
        return self::because('exchange_not_allowed', "IAD-55: a return in status {$status} cannot become an exchange (it must be inspected and not yet exchanged).");
    }

    public static function exchangeWithoutReplacement(): self
    {
        return self::because('exchange_without_replacement', 'IAD-55: an exchange needs at least one replacement line.');
    }

    public static function exchangeCurrencyMismatch(string $original, string $replacement): self
    {
        return self::because('exchange_currency_mismatch', "IAD-56: the replacement is priced in {$replacement} but the returned goods were paid in {$original}; the credit cannot be carried across currencies.");
    }

    public static function noExcessToRefund(): self
    {
        return self::because('no_excess_to_refund', 'IAD-57: this exchange has no unused credit left to pay back.');
    }

    public static function cardProviderUnavailable(): self
    {
        return self::because('card_provider_unavailable', 'IAD-57: the card provider of this order cannot refund from the panel; pay it back in the provider panel.');
    }
}
