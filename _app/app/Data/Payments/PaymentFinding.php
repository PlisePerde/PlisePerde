<?php

declare(strict_types=1);

namespace App\Data\Payments;

/**
 * A difference to record: which check saw it, what it is about (an identifier, never personal data) and the two values.
 */
final readonly class PaymentFinding
{
    public const string UNRESOLVED_OPERATION = 'unresolved_operation';

    public const string UNMATCHED_NOTIFICATION = 'unmatched_notification';

    public const string CALLBACK_MISMATCH = 'callback_mismatch';

    public const string PAYMENT_EFFECTS = 'payment_effects';

    public const string REFUND_CAPACITY = 'refund_capacity';

    public const string PSP_SETTLEMENT = 'psp_settlement';

    public const string ORDER_TOTALS = 'order_totals';

    /** The carrier paid over another amount than the order's (cash on delivery, ODM-38a). */
    public const string COD_DIFFERENCE = 'cod_difference';

    /** The checks of this module; the review screen lists only these (other modules may write findings of their own). */
    public const array CHECKS = [self::UNRESOLVED_OPERATION, self::UNMATCHED_NOTIFICATION, self::CALLBACK_MISMATCH, self::PAYMENT_EFFECTS, self::REFUND_CAPACITY, self::PSP_SETTLEMENT, self::ORDER_TOTALS, self::COD_DIFFERENCE];

    /** Subject prefix of a payment attempt whose result stays unknown. */
    public const string ATTEMPT_SUBJECT = 'attempt:';

    public function __construct(
        public string $checkKey,
        public string $subjectKey,
        public string $detail,
        public ?int $expected = null,
        public ?int $actual = null,
    ) {}

    /**
     * The sentence staff read, in the language of the panel (Q-29). It never carries an amount: the two values are shown apart,
     * only to staff who may see prices.
     *
     * @param  array<string, string|int>  $replace
     */
    public static function detail(string $key, array $replace = []): string
    {
        return (string) __('order_ops.findings.details.'.$key, $replace, 'tr');
    }

    public static function providerName(string $provider): string
    {
        return self::named('order_ops.providers.', $provider);
    }

    public static function operationKindName(string $kind): string
    {
        return self::named('order_ops.findings.operation_kinds.', $kind);
    }

    private static function named(string $prefix, string $code): string
    {
        return trans()->has($prefix.$code, 'tr') ? (string) __($prefix.$code, [], 'tr') : $code;
    }
}
