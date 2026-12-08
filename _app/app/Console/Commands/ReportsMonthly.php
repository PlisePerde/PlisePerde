<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Localization\ShopClock;
use App\Services\Operations\Periodic\PeriodicTaskLedger;
use App\Services\Reports\MonthlyMeasurementReport;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('reports:monthly {--month= : Month as YYYY-MM (default: the month that just ended)}')]
#[Description('Build the monthly measurement report (Core Web Vitals, conversion, searches without results, payments, backups) and store it as JSON')]
final class ReportsMonthly extends Command
{
    public function handle(MonthlyMeasurementReport $report, PeriodicTaskLedger $ledger): int
    {
        $option = $this->option('month');

        try {
            $month = is_string($option) && $option !== '' ? CarbonImmutable::createFromFormat('!Y-m', $option, 'UTC') : app(ShopClock::class)->now()->subMonthNoOverflow()->startOfMonth();
        } catch (Throwable) {
            $month = null;
        }

        if (! $month instanceof CarbonImmutable) {
            $this->components->error('The month must look like 2026-10.');

            return self::INVALID;
        }

        $data = $report->build($month);
        $path = config()->string('success_metrics.report_directory').'/'.$data['month'].'.json';
        Storage::disk('local')->put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $ledger->record('monthly_report', $data['month']);
        $this->line((string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->components->info('Saved to storage/app/private/'.$path);

        return self::SUCCESS;
    }
}
