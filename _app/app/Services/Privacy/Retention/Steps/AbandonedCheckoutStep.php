<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\RetentionStep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The contact data of an abandoned checkout (data-retention.md §2) is deleted after `legal.periods.abandoned_checkout_days`
 * without activity. It is held back like every other candidate period until counsel confirmed the defaults (RET-02).
 */
final class AbandonedCheckoutStep implements RetentionStep
{
    public function key(): string
    {
        return 'abandoned_checkouts';
    }

    public function needsConfirmation(): bool
    {
        return true;
    }

    public function periodIsSet(): bool
    {
        return false;
    }

    public function cutoff(): CarbonImmutable
    {
        return CarbonImmutable::now()->subDays(config()->integer('legal.periods.abandoned_checkout_days'));
    }

    public function countDue(): int
    {
        return $this->due()->count();
    }

    public function end(): int
    {
        $ended = 0;

        do {
            $ids = $this->due()->orderBy('id')->limit(config()->integer('ops.prune.batch_size'))->pluck('id')->all();
            $ended += $ids === [] ? 0 : DB::table('abandoned_checkouts')->whereIn('id', $ids)->delete();
        } while ($ids !== []);

        return $ended;
    }

    private function due(): Builder
    {
        return DB::table('abandoned_checkouts')->where('last_activity_at', '<', $this->cutoff());
    }
}
