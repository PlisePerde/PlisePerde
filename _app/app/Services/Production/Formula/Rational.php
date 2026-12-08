<?php

declare(strict_types=1);

namespace App\Services\Production\Formula;

use App\Exceptions\Production\FormulaException;

/**
 * Exact fraction of two integers; intermediate results are never rounded until a function says so (URT-10).
 */
final readonly class Rational
{
    public int $numerator;

    public int $denominator;

    public function __construct(int $numerator, int $denominator = 1)
    {
        if ($denominator === 0) {
            throw FormulaException::arithmetic('division by zero');
        }

        $divisor = $this->gcd(abs($numerator), abs($denominator)) ?: 1;
        $sign = $denominator < 0 ? -1 : 1;
        $this->numerator = $sign * intdiv($numerator, $divisor);
        $this->denominator = abs(intdiv($denominator, $divisor));
    }

    public function plus(self $other): self
    {
        return new self($this->mul($this->numerator, $other->denominator) + $this->mul($other->numerator, $this->denominator), $this->mul($this->denominator, $other->denominator));
    }

    public function minus(self $other): self
    {
        return $this->plus(new self(-$other->numerator, $other->denominator));
    }

    public function times(self $other): self
    {
        return new self($this->mul($this->numerator, $other->numerator), $this->mul($this->denominator, $other->denominator));
    }

    public function dividedBy(self $other): self
    {
        if ($other->numerator === 0) {
            throw FormulaException::arithmetic('division by zero');
        }

        return new self($this->mul($this->numerator, $other->denominator), $this->mul($this->denominator, $other->numerator));
    }

    public function compare(self $other): int
    {
        return $this->mul($this->numerator, $other->denominator) <=> $this->mul($other->numerator, $this->denominator);
    }

    public function ceil(): int
    {
        return intdiv($this->numerator, $this->denominator) + ($this->numerator % $this->denominator > 0 ? 1 : 0);
    }

    public function floor(): int
    {
        return intdiv($this->numerator, $this->denominator) - ($this->numerator % $this->denominator < 0 ? 1 : 0);
    }

    /**
     * Half away from zero.
     */
    public function round(): int
    {
        $n = $this->numerator;
        $d = $this->denominator;

        return $n >= 0 ? intdiv(2 * $n + $d, 2 * $d) : -intdiv(-2 * $n + $d, 2 * $d);
    }

    public function isInteger(): bool
    {
        return $this->denominator === 1;
    }

    private function mul(int $a, int $b): int
    {
        $product = bcmul((string) $a, (string) $b);

        if (bccomp($product, (string) PHP_INT_MAX) > 0 || bccomp($product, (string) PHP_INT_MIN) < 0) {
            throw FormulaException::arithmetic('number too large');
        }

        return (int) $product;
    }

    private function gcd(int $a, int $b): int
    {
        while ($b !== 0) {
            [$a, $b] = [$b, $a % $b];
        }

        return $a;
    }
}
