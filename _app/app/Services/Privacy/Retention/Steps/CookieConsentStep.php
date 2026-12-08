<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\PeriodStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Proof of cookie choices: deleted once the retention period has passed (data-retention.md §2).
 */
final class CookieConsentStep extends PeriodStep
{
    public function key(): string
    {
        return 'cookie_consents';
    }

    protected function setting(): string
    {
        return 'cookie_consent_retention_years';
    }

    protected function due(CarbonImmutable $cutoff): Builder
    {
        return DB::table('cookie_consents')->where('created_at', '<', $cutoff);
    }

    protected function endBatch(array $ids): void
    {
        DB::table('cookie_consents')->whereIn('id', $ids)->delete();
    }
}
