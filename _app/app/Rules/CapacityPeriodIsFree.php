<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A weekday of a production line may have only one capacity in force at any day: the validity period of a new or edited row must not
 * overlap another row of the same line and weekday (an open end counts as "for ever"). The weekday field carries the rule.
 */
final readonly class CapacityPeriodIsFree implements ValidationRule
{
    public function __construct(private mixed $capacityKey, private mixed $validFrom, private mixed $validUntil, private ?int $ignoreId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($this->capacityKey) || ! is_string($this->validFrom) || $this->validFrom === '') {
            return;
        }

        $until = is_string($this->validUntil) && $this->validUntil !== '' ? $this->validUntil : null;

        $overlaps = self::overlaps($this->capacityKey, $value, $this->validFrom, $until, $this->ignoreId);

        if ($overlaps) {
            $fail('admin.calendar.period_overlaps')->translate();
        }
    }

    /**
     * Whether another row of the line and weekday is in force on any day of the period (an open end counts as "for ever"). The model
     * asks the same question when it saves, so a write that bypasses the form (or races it) is refused too.
     */
    public static function overlaps(string $capacityKey, mixed $weekday, string $validFrom, ?string $validUntil, ?int $ignoreId): bool
    {
        return DB::table('production_capacities')
            ->where('capacity_key', $capacityKey)
            ->where('weekday', $weekday)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->when($validUntil !== null, fn ($query) => $query->where('valid_from', '<=', $validUntil))
            ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $validFrom))
            ->exists();
    }
}
