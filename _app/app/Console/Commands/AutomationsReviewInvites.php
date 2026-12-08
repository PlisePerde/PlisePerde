<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Reviews\ReviewInvites;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('automations:review-invites')]
#[Description('Invite buyers to review delivered orders once, after the configured delay (OTM-41)')]
final class AutomationsReviewInvites extends Command
{
    public function handle(ReviewInvites $invites): int
    {
        $this->components->info('Invited '.$invites->run().' order(s).');

        return self::SUCCESS;
    }
}
