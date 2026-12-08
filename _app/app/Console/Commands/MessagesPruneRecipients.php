<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Messaging\MessageRecipientPruner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('messages:prune-recipients')]
#[Description('Empty message_logs.recipient_key of sends older than messaging.recipient_retention_days (docs/04-database/data-retention.md)')]
final class MessagesPruneRecipients extends Command
{
    public function handle(MessageRecipientPruner $pruner): int
    {
        $days = config('messaging.recipient_retention_days');

        if (! is_int($days) || $days < 1) {
            $this->components->info('No retention period is set; nothing changed.');

            return self::SUCCESS;
        }

        $this->components->info($pruner->prune($days).' recipient addresses removed.');

        return self::SUCCESS;
    }
}
