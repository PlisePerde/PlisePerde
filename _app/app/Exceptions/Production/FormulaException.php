<?php

declare(strict_types=1);

namespace App\Exceptions\Production;

use App\Services\Production\Formula\FormulaParser;

/**
 * A formula failed to parse, used something outside the white list, or produced no usable number (URT-08…URT-13). It is a recipe failure too, so the callers that treat a bad recipe as "cannot be produced" (cart, stock, checkout) catch it as well.
 */
final class FormulaException extends RecipeException
{
    public static function syntax(string $detail): self
    {
        return new self('Formula syntax error: '.$detail);
    }

    public static function notAllowed(string $what): self
    {
        return new self('Formula uses something outside the white list: '.$what);
    }

    public static function tooComplex(): self
    {
        return new self(sprintf('Formula exceeds %d nodes or %d nested levels.', FormulaParser::MAX_NODES, FormulaParser::MAX_DEPTH));
    }

    public static function arithmetic(string $detail): self
    {
        return new self('Formula cannot be evaluated: '.$detail);
    }
}
