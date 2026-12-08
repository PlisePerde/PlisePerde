<?php

declare(strict_types=1);

namespace App\Data\Payments;

/**
 * One instalment choice as the payment provider returns it for a card BIN (ODM-22): the application never divides amounts itself.
 */
final readonly class InstallmentOption
{
    public function __construct(
        public int $count,
        public int $installmentAmountMinor,
        public int $totalMinor,
    ) {}

    /**
     * @return array{count: int, installmentAmountMinor: int, totalMinor: int}
     */
    public function toArray(): array
    {
        return ['count' => $this->count, 'installmentAmountMinor' => $this->installmentAmountMinor, 'totalMinor' => $this->totalMinor];
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): ?self
    {
        if (! isset($data['count'], $data['installmentAmountMinor'], $data['totalMinor']) || ! is_int($data['count']) || ! is_int($data['installmentAmountMinor']) || ! is_int($data['totalMinor'])) {
            return null;
        }

        return new self($data['count'], $data['installmentAmountMinor'], $data['totalMinor']);
    }
}
