<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\Enums\RoundingMode;
use App\Services\Pricing\Allocation;
use InvalidArgumentException;
use JsonSerializable;
use OverflowException;

/**
 * Immutable amount in minor units (signed 64 bit) with currency; no floats (ADR-0009).
 */
final readonly class Money implements JsonSerializable
{
    /** Largest integer a JavaScript number represents exactly. */
    private const int JS_SAFE_INTEGER = 9007199254740991;

    private const int MAX_EXPONENT = 6;

    private function __construct(
        public int $minor,
        public string $currencyCode,
        public int $exponent,
    ) {}

    public static function ofMinor(int $minor, string $currencyCode, int $exponent): self
    {
        if (preg_match('/^[A-Z]{3}$/', $currencyCode) !== 1) {
            throw new InvalidArgumentException('Currency code must be three uppercase letters.');
        }

        if ($exponent < 0 || $exponent > self::MAX_EXPONENT) {
            throw new InvalidArgumentException('Currency exponent is out of range.');
        }

        return new self($minor, $currencyCode, $exponent);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->checked(bcadd((string) $this->minor, (string) $other->minor)), $this->currencyCode, $this->exponent);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->checked(bcsub((string) $this->minor, (string) $other->minor)), $this->currencyCode, $this->exponent);
    }

    public function negate(): self
    {
        return new self($this->checked(bcmul((string) $this->minor, '-1')), $this->currencyCode, $this->exponent);
    }

    /**
     * Multiplies by numerator / denominator using exact integer arithmetic, rounding once at the end.
     */
    public function multiplyByRatio(int $numerator, int $denominator, RoundingMode $mode): self
    {
        if ($denominator < 1) {
            throw new InvalidArgumentException('Denominator must be positive.');
        }

        $product = bcmul((string) $this->minor, (string) $numerator);
        $negative = str_starts_with($product, '-');
        $magnitude = ltrim($product, '-');
        $quotient = bcdiv($magnitude, (string) $denominator, 0);
        $remainder = bcmod($magnitude, (string) $denominator);
        $twice = bcmul($remainder, '2');
        $comparison = bccomp($twice, (string) $denominator);

        $roundUp = match ($mode) {
            RoundingMode::HalfUp => $comparison >= 0,
            RoundingMode::HalfEven => $comparison > 0 || ($comparison === 0 && bcmod($quotient, '2') === '1'),
        };

        if ($roundUp) {
            $quotient = bcadd($quotient, '1');
        }

        return new self($this->checked($negative ? bcmul($quotient, '-1') : $quotient), $this->currencyCode, $this->exponent);
    }

    /**
     * @return list<self>
     */
    public function split(int $parts): array
    {
        return $this->fromShares(Allocation::split($this->minor, $parts));
    }

    /**
     * @param  list<int>  $ratios
     * @return list<self>
     */
    public function allocate(array $ratios): array
    {
        return $this->fromShares(Allocation::byRatios($this->minor, $ratios));
    }

    public function isZero(): bool
    {
        return $this->minor === 0;
    }

    public function isNegative(): bool
    {
        return $this->minor < 0;
    }

    public function equals(self $other): bool
    {
        return $this->minor === $other->minor
            && $this->currencyCode === $other->currencyCode
            && $this->exponent === $other->exponent;
    }

    /**
     * @return array{minor: int|string, currency_code: string, currency_exponent: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'minor' => abs($this->minor) > self::JS_SAFE_INTEGER ? (string) $this->minor : $this->minor,
            'currency_code' => $this->currencyCode,
            'currency_exponent' => $this->exponent,
        ];
    }

    /**
     * @param  list<int>  $shares
     * @return list<self>
     */
    private function fromShares(array $shares): array
    {
        return array_map(fn (int $share): self => new self($share, $this->currencyCode, $this->exponent), $shares);
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currencyCode !== $other->currencyCode || $this->exponent !== $other->exponent) {
            throw new InvalidArgumentException('Currency mismatch.');
        }
    }

    /**
     * @param  numeric-string  $value
     */
    private function checked(string $value): int
    {
        if (bccomp($value, (string) PHP_INT_MAX) > 0 || bccomp($value, (string) PHP_INT_MIN) < 0) {
            throw new OverflowException('Amount exceeds the signed 64 bit range.');
        }

        return (int) $value;
    }
}
