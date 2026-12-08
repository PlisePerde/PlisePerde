<?php

declare(strict_types=1);

namespace App\Data\Promotions;

/**
 * What a promotion is measured against: the cart's lines (service lines only count for a promotion that includes them, KMP-09).
 * Money is in minor units, net of VAT (or the typed amounts with VAT when the catalogue holds VAT-included amounts, spec 062); unit prices list every unit once; the area is the sum of the lines' billable
 * area in mm². A basis made from lines can be narrowed to the lines a promotion targets.
 */
final readonly class CartBasis
{
    /**
     * @param  list<int>  $unitNetMinor  net price of each discountable unit
     * @param  list<CartLine>  $lines  the lines the figures come from; empty when only the totals are known
     */
    public function __construct(public int $netMinor, public int $quantity, public array $unitNetMinor = [], public int $areaMm2 = 0, public array $lines = []) {}

    /**
     * @param  list<CartLine>  $lines
     */
    public static function fromLines(array $lines): self
    {
        $units = [];

        foreach ($lines as $line) {
            array_push($units, ...array_fill(0, $line->quantity, $line->unitNetMinor));
        }

        return new self(
            array_sum(array_map(static fn (CartLine $line): int => $line->netMinor, $lines)),
            array_sum(array_map(static fn (CartLine $line): int => $line->quantity, $lines)),
            $units,
            array_sum(array_map(static fn (CartLine $line): int => $line->areaMm2, $lines)),
            $lines,
        );
    }

    /**
     * The same cart without the lines that carry a dealer discount (B2B-16); null when every line is a retail line.
     */
    public function retail(): ?self
    {
        $retail = array_values(array_filter($this->lines, static fn (CartLine $line): bool => ! $line->dealer));

        return count($retail) === count($this->lines) ? null : self::fromLines($retail);
    }

    /**
     * The same cart without its service lines, which a promotion only reaches when it says so (KMP-09).
     */
    public function withoutServices(): self
    {
        return array_any($this->lines, static fn (CartLine $line): bool => $line->service) ? $this->only(static fn (CartLine $line): bool => ! $line->service) : $this;
    }

    /**
     * @param  callable(CartLine): bool  $keep
     */
    public function only(callable $keep): self
    {
        return self::fromLines(array_values(array_filter($this->lines, $keep)));
    }

    /**
     * @return list<int> the cart positions of the lines
     */
    public function positions(): array
    {
        return array_map(static fn (CartLine $line): int => $line->position, $this->lines);
    }
}
