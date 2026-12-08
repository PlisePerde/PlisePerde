<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Media\MissingAltReport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('media:alt-report')]
#[Description('Tell the media editors how many pictures have no alt text')]
final class MediaAltReport extends Command
{
    public function handle(MissingAltReport $report): int
    {
        $this->components->info($report->notifyEditors().' pictures without alt text.');

        return self::SUCCESS;
    }
}
