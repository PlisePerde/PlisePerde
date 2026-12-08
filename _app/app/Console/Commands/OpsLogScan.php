<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\Health\AlertMail;
use App\Services\Operations\LogSecretScanner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:log-scan')]
#[Description('Weekly scan of storage/logs for credential-shaped values; a hit is mailed as an incident (OPS-02-0387)')]
final class OpsLogScan extends Command
{
    public function handle(LogSecretScanner $scanner, AlertMail $mail): int
    {
        $hits = $scanner->scan(storage_path('logs'));

        if ($hits === []) {
            $this->components->info('No credential-shaped values found in the logs.');

            return self::SUCCESS;
        }

        foreach ($hits as $hit) {
            $this->line($hit);
        }

        $mail->send('[P2]', 'log secret scan found '.count($hits).' hit(s)', implode("\n", array_slice($hits, 0, 50)));
        $this->components->error(count($hits).' hit(s); treat each one as an incident (secrets-licenses.md §6).');

        return self::FAILURE;
    }
}
