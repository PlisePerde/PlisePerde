<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\Health\AlertMail;
use App\Services\Operations\Health\AlertState;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:health-digest')]
#[Description('Mail the weekly summary of the P3 health findings collected by ops:health')]
final class OpsHealthDigest extends Command
{
    public function handle(AlertState $state, AlertMail $mail): int
    {
        $digest = $state->digest();

        if ($digest === []) {
            $this->components->info('Nothing to report.');

            return self::SUCCESS;
        }

        $lines = array_map(static fn (array $entry): string => $entry['line'].' (seen on '.$entry['count'].' day(s))', $digest);

        if (! $mail->send('[P3]', 'weekly summary: '.implode(', ', array_keys($digest)), implode("\n", $lines))) {
            $this->components->error('The summary could not be sent; it is kept for the next run.');

            return self::FAILURE;
        }

        $state->clearDigest();
        $this->components->info('Summary sent.');

        return self::SUCCESS;
    }
}
