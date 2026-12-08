<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Audit\Archive\AuditChainVerifier;
use App\Services\Backup\BackupNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('audit:verify')]
#[Description('Check that the audit log still matches the digest chain of its offsite copies')]
final class AuditVerify extends Command
{
    public function handle(AuditChainVerifier $verifier, BackupNotifier $notifier): int
    {
        $result = $verifier->verify();
        $this->components->info("Checked {$result['segments']} segments; {$result['uncomparable']} could not be compared after retention. Chain head: ".($result['head'] ?? '-'));

        if ($result['broken'] === []) {
            return self::SUCCESS;
        }

        foreach ($result['broken'] as $line) {
            $this->components->error($line);
        }

        $notifier->unhealthy(['audit chain: '.implode(', ', array_slice($result['broken'], 0, 10))]);

        return self::FAILURE;
    }
}
