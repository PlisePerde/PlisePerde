<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Messaging\IysBacklog;
use App\Services\Messaging\IysInbound;
use App\Services\Messaging\IysOutbound;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('iys:sync')]
#[Description('Send queued permission events to the İYS and take over the changes made there (IYS-12…IYS-15)')]
final class IysSync extends Command
{
    public function handle(IysOutbound $outbound, IysInbound $inbound, IysBacklog $backlog): int
    {
        $sent = $outbound->run();
        $pulled = $inbound->pull();

        $this->components->info(sprintf('İYS: %d sent, %d to retry, %d failed; %d change(s) taken over, %d ignored.', $sent['sent'], $sent['retried'], $sent['failed'], $pulled['applied'], $pulled['ignored']));

        $overdue = $outbound->overdueCount();
        $backlog->alertWhenOverdue($overdue);

        if ($overdue > 0) {
            Log::warning('iys.sync.overdue', ['events' => $overdue, 'deadline_business_days' => config()->integer('iys.sync_deadline_business_days')]);
            $this->components->warn(sprintf('İYS: %d event(s) are past the legal sending deadline.', $overdue));
        }

        return self::SUCCESS;
    }
}
