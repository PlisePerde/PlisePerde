<?php

declare(strict_types=1);

namespace App\Exceptions\Customers;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

/**
 * A group price list entry that cannot be saved; `field` names the form field the message belongs to.
 */
final class GroupPriceException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'group_price';

    public string $field = 'product_id';

    public static function priceRequired(): self
    {
        return self::forField('price_minor', 'price_required', 'The product is priced by a fixed price or per square metre: the group price is required.');
    }

    public static function priceNotPositive(): self
    {
        return self::forField('price_minor', 'price_not_positive', 'A group price must be greater than zero; a zero price would sell for free.');
    }

    public static function matrixRequired(): self
    {
        return self::forField('price_matrix_id', 'matrix_required', 'The product is priced by a matrix: a group matrix is required.');
    }

    public static function matrixOfOtherProduct(): self
    {
        return self::forField('price_matrix_id', 'matrix_other_product', 'The matrix must be an active matrix of the same product.');
    }

    public static function variantOfOtherProduct(): self
    {
        return self::forField('product_variant_id', 'variant_other_product', 'The variant must belong to the product.');
    }

    public static function notPriceable(): self
    {
        return self::forField('product_id', 'not_priceable', 'Services and fabric samples have no group price.');
    }

    public static function duplicate(): self
    {
        return self::forField('product_id', 'duplicate', 'This product or variant already has a price in the group.');
    }

    private static function forField(string $field, string $reason, string $message): self
    {
        $exception = self::because($reason, $message);
        $exception->field = $field;

        return $exception;
    }
}
