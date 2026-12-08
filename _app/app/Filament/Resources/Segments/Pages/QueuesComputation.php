<?php

declare(strict_types=1);

namespace App\Filament\Resources\Segments\Pages;

use App\Jobs\RecomputeSegment;
use App\Models\Segment;
use App\Services\Segments\SegmentUsage;
use Illuminate\Support\Facades\Auth;

/**
 * A saved segment is computed again in the background; until then its list is marked as out of date (BJ-02).
 */
trait QueuesComputation
{
    private function queueComputation(): void
    {
        $segment = $this->getRecord();

        if ($segment instanceof Segment) {
            app(SegmentUsage::class)->markStale($segment->id);
            RecomputeSegment::dispatch($segment->id, (int) Auth::id());
        }
    }
}
