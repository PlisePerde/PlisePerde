<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\IysProvider;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Services\Localization\ShopClock;
use App\Services\Notifications\StaffAlerts;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * What is still waiting to reach the İYS, in words for staff: without it an empty error list reads as "all sent" even when
 * nothing is being sent at all (IYS-12).
 */
final readonly class IysBacklog
{
    private const string ALERTED_KEY = 'iys:overdue-alerted';

    public function __construct(private IysOutbound $outbound, private IysProviders $providers, private ShopClock $clock, private StaffAlerts $alerts) {}

    public function summary(): string
    {
        $waiting = DB::table('iys_sync_jobs')->where('direction', 'outbound')->where('status', 'pending');
        $count = (clone $waiting)->count();
        $text = (string) __('order_ops.iys.backlog', ['count' => $count, 'overdue' => $this->outbound->overdueCount()]);

        if ($count > 0) {
            $text .= ' '.__('order_ops.iys.oldest', ['date' => $this->clock->panelDateTime($waiting->min('created_at').' UTC')]);
        }

        return $this->providers->active() instanceof IysProvider ? $text : $text.' '.__('order_ops.iys.not_configured');
    }

    /**
     * Tells the staff once a day while events are past the legal deadline.
     */
    public function alertWhenOverdue(int $overdue): void
    {
        if ($overdue === 0 || ! Cache::add(self::ALERTED_KEY, true, now()->addDay())) {
            return;
        }

        $this->alerts->toHolders('ViewAny:IysSyncJob', new StaffNotice((string) __('order_ops.iys.overdue_alert', ['count' => $overdue], 'tr'), StaffNoticeLevel::Warning));
    }
}
