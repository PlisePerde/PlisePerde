<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Workshop state of a production job (`production_jobs.status`, URT-14…URT-19) and the moves allowed between the states.
 */
enum ProductionJobStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Queued = 'queued';
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Done = 'done';
    case QcPassed = 'qc_passed';
    case Rework = 'rework';
    case Cancelled = 'cancelled';

    /**
     * The states of a job whose cutting has begun (material consumed): nothing may change its line any more.
     *
     * @return list<string>
     */
    public static function started(): array
    {
        return [self::InProgress->value, self::Done->value, self::QcPassed->value, self::Rework->value];
    }

    /**
     * The states a job may move to from this one.
     *
     * @return list<self>
     */
    public function moves(): array
    {
        return match ($this) {
            self::Queued => [self::Scheduled, self::InProgress, self::Cancelled],
            self::Scheduled => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Done, self::Cancelled],
            self::Done => [self::QcPassed, self::Rework],
            self::Rework => [self::InProgress],
            self::QcPassed, self::Cancelled => [],
        };
    }

    public function canMoveTo(self $to): bool
    {
        return in_array($to, $this->moves(), true);
    }

    public static function labelGroup(): string
    {
        return 'admin.production.statuses';
    }
}
