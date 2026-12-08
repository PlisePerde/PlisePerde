<?php

declare(strict_types=1);

namespace App\Exceptions\Production;

use App\Services\Production\RecipeResolver;
use RuntimeException;

/**
 * The configuration cannot be produced from the active recipe (URT-03, URT-13): the order must not be accepted.
 */
class RecipeException extends RuntimeException
{
    /** What staff read: the key under `order_ops.recipe.reasons`, with its values. */
    private string $reason = 'unusable';

    /** @var array<string, int|string> */
    private array $values = [];

    public function userMessage(): string
    {
        return (string) __('order_ops.recipe.reasons.'.$this->reason, $this->values);
    }

    /**
     * @param  array<string, int|string>  $values
     */
    private static function because(string $reason, array $values, string $message): self
    {
        $exception = new self($message);
        $exception->reason = $reason;
        $exception->values = $values;

        return $exception;
    }

    public static function noActiveRecipe(int $productId): self
    {
        return self::because('no_active', [], "Product {$productId} has no active recipe.");
    }

    public static function noStockMaterial(int $variantId): self
    {
        return self::because('no_stock_material', [], "Variant {$variantId} of a stocked product is not bound to a stock material (STK-02).");
    }

    public static function unmappedOption(int $optionId, string $role): self
    {
        return self::because('unmapped_option', ['role' => $role], "Option {$optionId} has no {$role} material mapping.");
    }

    public static function missingSelection(int $groupId): self
    {
        return self::because('missing_selection', [], "A recipe line needs a choice in option group {$groupId}.");
    }

    public static function outOfRange(int $lineNo): self
    {
        return self::because('out_of_range', ['line' => $lineNo], "Recipe line {$lineNo} produced a quantity outside 1…".RecipeResolver::MAX_QUANTITY.'.');
    }
}
