<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\TechnicalRecordPruner;
use App\Services\Outbox\HandledEvents;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('outbox:prune')]
#[Description('Delete published outbox messages older than outbox.retention_days (docs/04-database/data-retention.md)')]
final class OutboxPrune extends Command
{
    public function handle(TechnicalRecordPruner $pruner, HandledEvents $handled): int
    {
        $this->components->info($pruner->pruneOutbox().' outbox messages deleted.');

        $this->components->info($handled->prune().' handled event markers deleted.');

        return self::SUCCESS;
    }
}
