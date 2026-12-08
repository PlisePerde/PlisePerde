<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Imported bank movements (data-retention.md §2): after the order records' period the sender and the description are masked;
 * the amount and the day stay as the accounting record.
 */
final class BankStatementLineStep extends PeriodStep
{
    private const string MASK = '-';

    public function key(): string
    {
        return 'bank_statement_lines';
    }

    protected function setting(): string
    {
        return 'order_personal_data_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('bank_statement_lines')->where('imported_at', '<', $cutoff)->where('description', '<>', self::MASK);
    }

    protected function endBatch(array $ids): void
    {
        DB::table('bank_statement_lines')->whereIn('id', $ids)->update(['description' => self::MASK, 'payer' => null]);
    }
}
