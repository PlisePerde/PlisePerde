<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The audit entries that prove money, invoices, measurement approvals, legal texts and privacy requests (`activitylog.kept_logs`):
 * the daily `activitylog:clean` never touches them; they end here, after the ten year record period (ADR 0139, ADR 0196), and
 * only after counsel has confirmed the periods (RET-02), like every other category.
 */
final class FinancialAuditLogStep extends PeriodStep
{
    public function key(): string
    {
        return 'financial_audit_log';
    }

    protected function setting(): string
    {
        return 'order_personal_data_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('activity_log')->whereIn('log_name', config()->array('activitylog.kept_logs'))->where('created_at', '<', $cutoff);
    }

    protected function endBatch(array $ids): void
    {
        DB::table('activity_log')->whereIn('id', $ids)->delete();
    }
}
