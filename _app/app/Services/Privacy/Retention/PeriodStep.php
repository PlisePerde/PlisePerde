<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

/**
 * Shared shape of a step: a query of due rows, ended batch by batch (RET-02 batches of 1000).
 */
abstract class PeriodStep implements RetentionStep
{
    public function __construct(protected readonly RetentionPeriods $periods) {}

    /** The retention setting that rules this step. */
    abstract protected function setting(): string;

    /** The rows whose period has run out and that are not ended yet. */
    abstract protected function due(CarbonImmutable $cutoff): Builder;

    /**
     * Ends one batch of due rows.
     *
     * @param  list<int>  $ids
     */
    abstract protected function endBatch(array $ids): void;

    public function needsConfirmation(): bool
    {
        return true;
    }

    public function periodIsSet(): bool
    {
        return $this->periods->isSet($this->setting());
    }

    public function cutoff(): CarbonImmutable
    {
        return CarbonImmutable::now()->subYears($this->periods->get($this->setting()));
    }

    public function countDue(): int
    {
        return $this->due($this->cutoff())->count();
    }

    public function end(): int
    {
        $cutoff = $this->cutoff();
        $ended = 0;

        while (true) {
            $ids = array_values(array_map(intval(...), $this->due($cutoff)->orderBy($this->idColumn())->limit($this->batchSize())->pluck($this->idColumn())->all()));

            if ($ids === []) {
                return $ended;
            }

            $this->endBatch($ids);
            $ended += count($ids);
        }
    }

    protected function idColumn(): string
    {
        return 'id';
    }

    protected function batchSize(): int
    {
        return config()->integer('ops.prune.batch_size');
    }
}
