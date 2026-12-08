<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Content\ScheduledPublisher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:publish-scheduled')]
#[Description('Publish the pages and blog posts whose scheduled time has come')]
final class ContentPublishScheduled extends Command
{
    public function handle(ScheduledPublisher $publisher): int
    {
        $this->components->info($publisher->publishDue().' scheduled records published.');

        return self::SUCCESS;
    }
}
