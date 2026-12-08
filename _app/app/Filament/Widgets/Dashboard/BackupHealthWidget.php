<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Pages\BackupArchive;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Backup\BackupConfig;
use App\Services\Backup\BackupDestinations;
use App\Services\Backup\Health\BackupHealthChecker;
use App\Services\Backup\Health\HealthIssue;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Number;
use Throwable;

/**
 * W10: age and size of the newest backup and the health verdict (admin-dashboard-widgets.md §6.11, K-04). Only the person who may manage
 * backups sees it. Scanning the archives costs file system calls, so a plain array (ISO-8601 text and integers, never an object) is
 * cached and the age is worked out from it at every render.
 */
final class BackupHealthWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    private const string CACHE_KEY = 'dashboard:backup-health';

    private const int FAILURE_CACHE_SECONDS = 60;

    private const int LISTED_ISSUES = 3;

    private const string SIZE_ISSUE = 'size';

    #[\Override]
    protected static ?int $sort = 13;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('manage_backups');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.backup.heading');
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $health = $this->health();
        $link = BackupArchive::canAccess() ? BackupArchive::getUrl() : null;

        if (! $health['readable']) {
            return [Stat::make(__('admin_dashboard.backup.status'), '—')->description(__('admin_dashboard.backup.unreadable'))->color('danger')->url($link)];
        }

        $newest = $health['newest_at'] === null ? null : CarbonImmutable::parse($health['newest_at'], 'UTC');
        $ageHours = $newest instanceof CarbonImmutable ? (int) floor($newest->diffInMinutes(now('UTC')) / 60) : null;
        $problems = $health['issue_count'];

        return [
            Stat::make(__('admin_dashboard.backup.age'), $ageHours === null ? __('admin_dashboard.backup.none') : __('admin_dashboard.backup.hours', ['count' => $ageHours]))
                ->color($ageHours === null || $ageHours > $health['max_age_hours'] ? 'danger' : 'success')
                ->url($link),
            Stat::make(__('admin_dashboard.backup.size'), $health['size_bytes'] === null ? '—' : Number::fileSize($health['size_bytes']))
                ->color($health['size_issue'] ? 'warning' : 'gray')
                ->url($link),
            Stat::make(__('admin_dashboard.backup.status'), $problems === 0 ? __('admin_dashboard.backup.healthy') : __('admin_dashboard.backup.problems', ['count' => $problems]))
                ->description($problems === 0 ? ($health['warning_count'] > 0 ? trans()->string('admin_dashboard.backup.warnings', ['count' => $health['warning_count']]) : null) : implode(' · ', $health['issue_lines']))
                ->color($problems > 0 ? 'danger' : ($health['warning_count'] > 0 ? 'warning' : 'success'))
                ->url($link),
        ];
    }

    /**
     * @return array{readable: bool, newest_at: string|null, size_bytes: int|null, max_age_hours: int, size_issue: bool, issue_count: int, issue_lines: list<string>, warning_count: int}
     */
    private function health(): array
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached)) {
            /** @var array{readable: bool, newest_at: string|null, size_bytes: int|null, max_age_hours: int, size_issue: bool, issue_count: int, issue_lines: list<string>, warning_count: int} $cached */
            return $cached;
        }

        try {
            $config = app(BackupConfig::class);
            $newest = app(BackupDestinations::class)->list($config->dailyType())[0] ?? null;
            $report = app(BackupHealthChecker::class)->check();
            $health = [
                'readable' => true,
                'newest_at' => $newest?->createdAt->utc()->toIso8601String(),
                'size_bytes' => $newest?->sizeBytes,
                'max_age_hours' => $config->maxAgeHours(),
                'size_issue' => array_any($report->issues, static fn (HealthIssue $issue): bool => $issue->code === self::SIZE_ISSUE),
                'issue_count' => count($report->issues),
                'issue_lines' => array_slice($report->displayLines(), 0, self::LISTED_ISSUES),
                'warning_count' => count($report->warnings),
            ];
            $seconds = config()->integer('dashboard.cache_seconds.backup');
        } catch (Throwable $exception) {
            report($exception);
            $health = ['readable' => false, 'newest_at' => null, 'size_bytes' => null, 'max_age_hours' => 0, 'size_issue' => false, 'issue_count' => 0, 'issue_lines' => [], 'warning_count' => 0];
            $seconds = self::FAILURE_CACHE_SECONDS;
        }

        Cache::put(self::CACHE_KEY, $health, $seconds);

        return $health;
    }
}
