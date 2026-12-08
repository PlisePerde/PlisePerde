<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\PrivacyDeadlines as Deadlines;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('privacy:deadlines')]
#[Description('Warn the staff about personal data requests that are close to or past their due date (RET-12)')]
final class PrivacyDeadlines extends Command
{
    public function handle(Deadlines $deadlines): int
    {
        $this->components->info('Announced '.$deadlines->warn().' request(s).');

        return self::SUCCESS;
    }
}
