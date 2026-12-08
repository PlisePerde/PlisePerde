<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Legal\LegalVersionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('legal:publish-scheduled')]
#[Description('Publish the approved legal texts whose planned start has come (YSL-10, YSL-12)')]
final class PublishScheduledLegalTexts extends Command
{
    public function handle(LegalVersionService $versions): int
    {
        $this->components->info("Published {$versions->publishDue()} legal text version(s).");

        return self::SUCCESS;
    }
}
