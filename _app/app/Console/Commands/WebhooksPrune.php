<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\TechnicalRecordPruner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('webhooks:prune')]
#[Description('Empty the verified bodies of handled webhook events older than payments.webhook_payload_retention_days (docs/04-database/data-retention.md)')]
final class WebhooksPrune extends Command
{
    public function handle(TechnicalRecordPruner $pruner): int
    {
        $this->components->info($pruner->pruneWebhookBodies().' webhook bodies emptied.');

        return self::SUCCESS;
    }
}
