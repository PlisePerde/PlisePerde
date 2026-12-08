<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Legal\LegalCopyArchive;
use App\Services\Legal\LegalFailureAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Renders the PDF copy of one accepted legal document in the background, after the order is saved: a failing PDF renderer
 * never reaches the customer at checkout, and the copy is rendered on first request anyway if this job never ran.
 */
final class ArchiveLegalCopy implements ShouldQueue
{
    use Queueable;

    public int $timeout = 60;

    public int $tries = 3;

    public function __construct(public readonly int $acceptanceId)
    {
        $this->onQueue(QueueName::Default->value);
    }

    /**
     * Growing waits before another attempt (queues-scheduler, "Geri cekilme").
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(LegalCopyArchive $archive): void
    {
        $archive->pdf($this->acceptanceId);
    }

    /** Every retry failed: the order stays valid, and the administrators are told its copy is missing. */
    public function failed(): void
    {
        $order = DB::table('order_legal_acceptances as a')->join('orders as o', 'o.id', '=', 'a.order_id')->where('a.id', $this->acceptanceId)->value('o.order_number');

        app(LegalFailureAlert::class)->copyFailed((string) ($order ?? $this->acceptanceId));
    }
}
