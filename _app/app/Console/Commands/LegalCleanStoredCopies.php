<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Legal\StoredCopyCleaner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('legal:clean-stored-copies {--apply : Write the changes (without it the command only reports)} {--include-issued : Also change copies whose PDF was already issued (the PDF is rebuilt from the cleaned text)}')]
#[Description('Remove the draft-text line and doubled full stops from stored order contract copies (reports only without --apply)')]
final class LegalCleanStoredCopies extends Command
{
    public function handle(StoredCopyCleaner $cleaner): int
    {
        $apply = (bool) $this->option('apply');
        $result = $cleaner->clean($apply, (bool) $this->option('include-issued'));

        $this->components->info(($apply ? 'Cleaned ' : 'Would clean ').count($result['changed']).' copy(ies); '.count($result['kept_as_evidence']).' with an issued PDF left untouched (see --include-issued).');

        if (! $apply && $result['changed'] !== []) {
            $this->components->warn('Run again with --apply to write the changes.');
        }

        return self::SUCCESS;
    }
}
