<?php

declare(strict_types=1);

namespace App\Data\Ai;

/**
 * Catalog facts the request may carry: a label for the target, plain lines for the prompt and the size limits in millimetres
 * the conflict check compares against (ICR-64). Never customer data.
 */
final readonly class AiFacts
{
    /**
     * @param  list<string>  $lines
     * @param  array{min_width: ?int, max_width: ?int, min_height: ?int, max_height: ?int}|null  $limits
     */
    public function __construct(public string $label, public array $lines, public ?array $limits = null) {}
}
