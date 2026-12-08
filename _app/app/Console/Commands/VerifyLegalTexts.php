<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Legal\LegalContentCheck;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('legal:verify-texts')]
#[Description('Check that no published legal text was changed after publication (content_hash reconciliation)')]
final class VerifyLegalTexts extends Command
{
    public function handle(LegalContentCheck $check): int
    {
        $broken = $check->mismatches();
        $check->alert($broken);

        if ($broken !== []) {
            $this->components->error('Changed after publication: version ids '.implode(', ', $broken));

            return self::FAILURE;
        }

        $this->components->info('Every published legal text matches its stored hash.');

        return self::SUCCESS;
    }
}
