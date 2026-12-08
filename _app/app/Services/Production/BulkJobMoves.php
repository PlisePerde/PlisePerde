<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\ProductionJobStatus;
use App\Exceptions\Production\ProductionJobException;
use App\Models\ProductionJob;
use Illuminate\Support\Facades\DB;

/**
 * The same step for many jobs (AS-05, ADR 0321). Each job moves on its own, through the very rules of a single move: one that may
 * not move is reported and the others are not held back. A bulk start cuts every job's material as reserved; a job cut
 * differently is started on its own.
 */
final readonly class BulkJobMoves
{
    public function __construct(private ProductionJobs $jobs) {}

    /**
     * @param  list<ProductionJob>  $selected  jobs the caller has already authorized one by one
     * @param  list<ProductionJobStatus>  $from  the statuses the step starts from
     * @return array{moved: int, refused: list<string>, mixed_lots: list<string>} each refusal as "order number: reason"
     */
    public function move(array $selected, array $from, ProductionJobStatus $to, int $actorId): array
    {
        $moved = 0;
        $refused = [];
        $mixedLots = [];

        foreach ($selected as $job) {
            try {
                $current = ProductionJobStatus::tryFrom((string) DB::table('production_jobs')->where('id', $job->id)->value('status'));

                if (! in_array($current, $from, true)) {
                    throw ProductionJobException::notAllowed((string) $current?->value, $to->value);
                }

                array_push($mixedLots, ...$this->jobs->move($job->public_id, $to->value, $actorId));
                $moved++;
            } catch (ProductionJobException $exception) {
                $refused[] = DB::table('orders')->where('id', $job->order_id)->value('order_number').': '.$exception->userMessage();
            }
        }

        return ['moved' => $moved, 'refused' => $refused, 'mixed_lots' => array_values(array_unique($mixedLots))];
    }
}
