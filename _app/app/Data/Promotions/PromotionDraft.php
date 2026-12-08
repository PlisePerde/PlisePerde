<?php

declare(strict_types=1);

namespace App\Data\Promotions;

/**
 * A promotion as an editor saves it: the row's columns, its title per language and its amounts per currency.
 */
final readonly class PromotionDraft
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, string>  $titles  locale => title
     * @param  list<array{currency_code: string, amount_minor: int|null, min_subtotal_minor: int|null, max_subtotal_minor: int|null}>  $amounts
     */
    public function __construct(public array $attributes, public array $titles, public array $amounts) {}
}
