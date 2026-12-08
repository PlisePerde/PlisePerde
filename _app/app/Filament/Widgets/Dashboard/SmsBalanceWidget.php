<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Resources\MessageLogs\MessageLogResource;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Messaging\SmsBalanceSnapshot;
use App\Settings\GeneralSettings;
use App\Settings\MessagingSettings;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * W8: the SMS credit the hourly check last read (admin-dashboard-widgets.md §6.9, K-03). It reads the stored snapshot only: no request
 * to the carrier is made while the page renders, and no credential ever reaches the widget.
 */
final class SmsBalanceWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    private const string TEST_PROVIDER = 'fake';

    #[\Override]
    protected static ?int $sort = 12;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:SmsBalanceWidget');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.sms.label');
    }

    /** One card fills the widget instead of a third of it (D-13). */
    #[\Override]
    protected function getColumns(): int
    {
        return 1;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $label = __('admin_dashboard.sms.label');
        $link = MessageLogResource::canViewAny() ? MessageLogResource::getUrl('index') : null;
        $settings = app(MessagingSettings::class);

        if (! $settings->sms_enabled) {
            return [Stat::make($label, '—')->description(__('admin_dashboard.sms.disabled'))->color('gray')->icon(Heroicon::OutlinedChatBubbleLeftRight)->url($link)];
        }

        $snapshot = app(SmsBalanceSnapshot::class)->read();
        $checked = $snapshot['checked_at'] === null ? null : CarbonImmutable::parse($snapshot['checked_at'], 'UTC');
        $failed = $snapshot['last_error_at'] !== null && (! $checked instanceof CarbonImmutable || CarbonImmutable::parse($snapshot['last_error_at'], 'UTC')->gt($checked));

        if ($snapshot['balance'] === null) {
            return [Stat::make($label, '—')->description($failed ? __('admin_dashboard.sms.unreadable') : __('admin_dashboard.sms.never_checked'))->color($failed ? 'danger' : 'gray')->icon(Heroicon::OutlinedChatBubbleLeftRight)->url($link)];
        }

        $notes = [__('admin_dashboard.sms.checked', ['at' => $checked?->setTimezone(app(GeneralSettings::class)->timezone)->format(config()->string('regional.date_time_format'))])];

        if ($failed) {
            $notes[] = __('admin_dashboard.sms.last_read_failed');
        }

        $stale = $checked?->lt(now('UTC')->subHours(config()->integer('dashboard.sms_stale_hours'))) === true;

        if ($stale) {
            $notes[] = __('admin_dashboard.sms.stale');
        }

        if ($snapshot['provider'] === self::TEST_PROVIDER) {
            $notes[] = __('admin_dashboard.sms.test_driver');
        }

        $threshold = $settings->sms_balance_alert_threshold;
        $color = match (true) {
            $threshold !== null && $snapshot['balance'] <= $threshold => 'danger',
            $failed || $stale => 'warning',
            $threshold === null => 'gray',
            default => 'success',
        };

        return [
            Stat::make($label, __('admin_dashboard.sms.credits', ['count' => $snapshot['balance']]))
                ->description(implode(' · ', $notes))
                ->color($color)
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->url($link),
        ];
    }
}
