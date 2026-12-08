<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Routing\SlugConflictReport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Run before switching a new language on: lists the content slugs the new `/xx/` prefix or any reserved name would shadow.
 */
#[Signature('slugs:conflicts {locale? : Code of a language about to be added}')]
#[Description('List stored slugs that clash with reserved names or with the prefix of a new language')]
final class SlugsConflicts extends Command
{
    public function handle(SlugConflictReport $report): int
    {
        $clashes = $report->find($this->argument('locale') === null ? null : (string) $this->argument('locale'));

        if ($clashes === []) {
            $this->components->info('No stored slug clashes with a reserved name.');

            return self::SUCCESS;
        }

        $this->table(['Slug', 'Language', 'Reason'], array_map(array_values(...), $clashes));

        return self::FAILURE;
    }
}
