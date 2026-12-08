<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\Retention\RetentionRun;
use App\Services\Privacy\Retention\Steps\ExpiredCredentialStep;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('otp:prune')]
#[Description('Delete one-time sign-in codes older than ops.prune.otp_codes_days and long expired sessions (docs/04-database/data-retention.md)')]
final class OtpPrune extends Command
{
    public function handle(RetentionRun $run): int
    {
        $this->components->info($run->runStep(ExpiredCredentialStep::class)['rows'].' expired sign-in record(s) deleted.');

        return self::SUCCESS;
    }
}
