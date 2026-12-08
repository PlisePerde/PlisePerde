<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\PendingErasures;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('privacy:apply-pending-erasures')]
#[Description('Delete (anonymise) the accounts whose waiting deletion request is no longer held back by open work')]
final class ApplyPendingErasures extends Command
{
    public function handle(PendingErasures $erasures): int
    {
        $this->components->info("Anonymised {$erasures->apply()} account(s).");

        return self::SUCCESS;
    }
}
