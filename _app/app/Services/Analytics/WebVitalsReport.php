<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Real visitors' Core Web Vitals of a date range (T-4.8.03): per metric the sample count, the 75th percentile and the share of
 * good and poor samples, and the same percentile per page type and per device. The 75th percentile is the nearest rank of the
 * sorted samples, read with an offset so MySQL and SQLite give the same number. Nothing here identifies a visitor.
 */
final readonly class WebVitalsReport
{
    private const int SHARE_SCALE = 100;

    public function __construct(private GeneralSettings $general) {}

    /**
     * @return array{summary: array<string, array{samples: int, p75: int|null, good_percent: int|null, poor_percent: int|null, rating: 'good'|'needs_improvement'|'poor'|null}>, by_page_type: list<array{name: string, samples: int, p75: array<string, int|null>}>, by_device: list<array{name: string, samples: int, p75: array<string, int|null>}>}
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = $this->general->timezone;
        $start = $from->shiftTimezone($timezone)->startOfDay()->utc();
        $end = $to->shiftTimezone($timezone)->endOfDay()->utc();
        $metrics = array_values(array_map(strval(...), config()->array('analytics.rum.report_metrics')));

        $summary = [];

        foreach ($metrics as $metric) {
            $summary[$metric] = $this->summarise($metric, $start, $end);
        }

        return [
            'summary' => $summary,
            'by_page_type' => $this->breakdown('page_type', $metrics, $start, $end),
            'by_device' => $this->breakdown('device', $metrics, $start, $end),
        ];
    }

    /**
     * The 75th percentile of one metric per shop day of the range (days without samples are left out), oldest first. Only the
     * values are held in memory, one number per sample, and the same nearest-rank rule as the summary applies.
     *
     * @return array<string, int> day (Y-m-d) => 75th percentile
     */
    public function dailyP75(CarbonImmutable $from, CarbonImmutable $to, string $metric): array
    {
        $timezone = $this->general->timezone;
        $start = $from->shiftTimezone($timezone)->startOfDay()->utc();
        $end = $to->shiftTimezone($timezone)->endOfDay()->utc();
        $perDay = [];

        foreach ($this->samples($metric, $start, $end)->orderBy('created_at')->select(['created_at', 'value_milli'])->cursor() as $sample) {
            $day = CarbonImmutable::parse((string) $sample->created_at, 'UTC')->setTimezone($timezone)->toDateString();
            $perDay[$day][] = (int) $sample->value_milli;
        }

        ksort($perDay);

        return array_map(static function (array $values): int {
            sort($values);

            return $values[intdiv(count($values) * 3 + 3, 4) - 1];
        }, $perDay);
    }

    /**
     * Whether a value of the metric is good, needs improvement or is poor.
     *
     * @return 'good'|'needs_improvement'|'poor'
     */
    public function rate(string $metric, int $value): string
    {
        $limits = config()->array('analytics.rum.thresholds.'.$metric);

        return match (true) {
            $value <= (int) $limits['good'] => 'good',
            $value > (int) $limits['poor'] => 'poor',
            default => 'needs_improvement',
        };
    }

    /**
     * @return array{samples: int, p75: int|null, good_percent: int|null, poor_percent: int|null, rating: 'good'|'needs_improvement'|'poor'|null}
     */
    private function summarise(string $metric, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $limits = config()->array('analytics.rum.thresholds.'.$metric);
        $row = $this->samples($metric, $start, $end)
            ->selectRaw('count(*) as total, coalesce(sum(case when value_milli <= ? then 1 else 0 end), 0) as good, coalesce(sum(case when value_milli > ? then 1 else 0 end), 0) as poor', [(int) $limits['good'], (int) $limits['poor']])
            ->first();
        $total = (int) ($row->total ?? 0);

        if ($row === null || $total === 0) {
            return ['samples' => 0, 'p75' => null, 'good_percent' => null, 'poor_percent' => null, 'rating' => null];
        }

        $p75 = $this->percentile75($this->samples($metric, $start, $end), $total);

        return [
            'samples' => $total,
            'p75' => $p75,
            'good_percent' => $this->percent((int) $row->good, $total),
            'poor_percent' => $this->percent((int) $row->poor, $total),
            'rating' => $this->rate($metric, $p75),
        ];
    }

    /**
     * @param  'page_type'|'device'  $dimension
     * @param  list<string>  $metrics
     * @return list<array{name: string, samples: int, p75: array<string, int|null>}>
     */
    private function breakdown(string $dimension, array $metrics, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = [];

        foreach ($metrics as $metric) {
            $counts = $this->samples($metric, $start, $end)->groupBy($dimension)->selectRaw($dimension.' as name, count(*) as total')->get();

            foreach ($counts as $count) {
                $name = (string) $count->name;
                $rows[$name] ??= ['name' => $name, 'samples' => 0, 'p75' => array_fill_keys($metrics, null)];
                $rows[$name]['samples'] = max($rows[$name]['samples'], (int) $count->total);
                $rows[$name]['p75'][$metric] = $this->percentile75($this->samples($metric, $start, $end)->where($dimension, $name), (int) $count->total);
            }
        }

        $rows = array_values($rows);
        usort($rows, static fn (array $one, array $other): int => [$other['samples'], $one['name']] <=> [$one['samples'], $other['name']]);

        return array_slice($rows, 0, config()->integer('analytics.rum.breakdown_rows'));
    }

    private function samples(string $metric, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return DB::table('web_vitals_samples')->where('metric', $metric)->where('created_at', '>=', $start)->where('created_at', '<=', $end);
    }

    private function percentile75(Builder $samples, int $total): int
    {
        return (int) $samples->orderBy('value_milli')->offset(intdiv($total * 3 + 3, 4) - 1)->limit(1)->value('value_milli');
    }

    private function percent(int $part, int $total): int
    {
        return intdiv($part * self::SHARE_SCALE * 2 + $total, 2 * $total);
    }
}
