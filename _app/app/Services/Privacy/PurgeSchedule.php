<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Settings\GeneralSettings;
use App\Settings\RetentionSettings;
use Cron\CronExpression;
use DateTimeInterface;

/**
 * When the personal data purge tasks run: the cron expression of `retention.purge_schedule`, read in the shop's time zone
 * (data-retention.md). It is asked every minute by the scheduler, so a change takes effect without a deployment. An
 * expression that cannot be read falls back to the documented monthly run instead of silently never purging.
 */
final readonly class PurgeSchedule
{
    public const string DEFAULT_EXPRESSION = '0 3 1 * *';

    public function isDue(?DateTimeInterface $now = null): bool
    {
        $expression = app(RetentionSettings::class)->purge_schedule;

        return new CronExpression(CronExpression::isValidExpression($expression) ? $expression : self::DEFAULT_EXPRESSION)
            ->isDue($now ?? now(), app(GeneralSettings::class)->timezone);
    }
}
