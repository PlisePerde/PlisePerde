<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Services\Localization\ShopClock;
use App\Settings\OrderSettings;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Customer-facing order numbers, PREFIX-YEAR-SEQUENCE (Q-61, SCO-16). The sequence is a per-year counter row that is
 * incremented and read inside the caller's order transaction: the row lock is held until that transaction ends, so two
 * orders can never read the same value, and a rolled-back order gives its value back. The prefix is read per call, so a
 * changed setting applies to the next order only and the counter never restarts when it changes.
 */
final readonly class OrderNumberGenerator
{
    private const string TABLE = 'order_number_sequences';

    public function __construct(
        private OrderSettings $settings,
        private ShopClock $clock,
        private OrderNumberFormat $format,
    ) {}

    public function next(): string
    {
        $prefix = $this->settings->number_prefix;

        if (! $this->format->isValidPrefix($prefix)) {
            throw new LogicException('The order number prefix setting is invalid.');
        }

        $year = $this->clock->now()->year;

        $number = $this->format->compose($prefix, $year, DB::transaction(fn (): int => $this->advance($year)));

        if (strlen($number) > OrderNumberFormat::MAX_LENGTH) {
            throw new LogicException('The order number does not fit the order_number column.');
        }

        return $number;
    }

    /**
     * One upsert statement takes the row lock directly: a separate "insert if missing" followed by an update would let two
     * first orders of a year hold shared locks on the new row and deadlock when both ask to update it. The column is backtick-quoted
     * because `last_value` is a reserved word in MySQL 8 (SQLite accepts the same quoting).
     */
    private function advance(int $year): int
    {
        $now = Carbon::now();
        $next = new Expression('`last_value` + 1');

        DB::table(self::TABLE)->upsert(['year' => $year, 'last_value' => 1, 'updated_at' => $now], ['year'], ['last_value' => $next, 'updated_at' => $now]);

        return (int) DB::table(self::TABLE)->where('year', $year)->lockForUpdate()->value('last_value');
    }
}
