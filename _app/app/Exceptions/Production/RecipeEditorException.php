<?php

declare(strict_types=1);

namespace App\Exceptions\Production;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

/**
 * A recipe draft cannot be saved or activated; the message is shown to the editor (URT-11).
 */
final class RecipeEditorException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'recipe';

    public static function notDraft(): self
    {
        return self::because('not_draft', 'Only a draft recipe can be changed.');
    }

    public static function noLines(): self
    {
        return self::because('no_lines', 'A recipe needs at least one line.');
    }

    public static function notProducible(int $productId): self
    {
        return self::because('not_producible', "Product {$productId} is not a stock tracked made-to-measure product.", ['product' => $productId]);
    }

    /**
     * @param  string  $reason  one of the `bad_line_*` keys of `failures.recipe`
     * @param  array<string, int|string>  $replace
     */
    public static function badLine(int $lineNo, string $reason, string $detail, array $replace = []): self
    {
        return self::because($reason, "Line {$lineNo}: {$detail}", ['line' => $lineNo, ...$replace]);
    }
}
