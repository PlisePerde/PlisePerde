<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Content\Texts\ContentTexts;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:apply-texts {--dry-run : Only list what would change}')]
#[Description('Write the versioned content translations and missing texts; texts edited in the panel are kept')]
final class ContentApplyTexts extends Command
{
    public function handle(ContentTexts $texts): int
    {
        $dryRun = $this->option('dry-run') === true;
        $report = $texts->apply(User::query()->orderBy('id')->firstOrFail(), $dryRun);

        foreach ($report->writtenLines() as $line) {
            $this->line(($dryRun ? 'would write ' : 'written ').$line);
        }

        foreach ($report->skippedLines() as $line) {
            $this->components->warn($line);
        }

        $this->components->info(count($report->writtenLines()).($dryRun ? ' to write, ' : ' written, ').$report->unchangedCount().' already in place, '.count($report->skippedLines()).' left alone.');

        return self::SUCCESS;
    }
}
