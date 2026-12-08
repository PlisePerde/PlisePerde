<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

/**
 * The routing of monitoring.md section 5. P1: mail at once. P2: mail and panel notice. P3: panel notice (once a day per
 * measurement) and the weekly digest. One run sends at most one alert mail; the same open measurement is mailed again only
 * after `ops_alert.repeat_after_minutes` or when it becomes more severe. When a measurement that was mailed disappears, a
 * "resolved" mail follows. With a root cause present (database down, scheduler stopped) the other findings are listed as
 * dependent (alert storm).
 */
final readonly class HealthAlerter
{
    private const array ROOT_CAUSES = ['database', 'M2'];

    public function __construct(private AlertMail $mail, private AlertState $state, private AlertPanelNotifier $panel) {}

    /**
     * @param  list<HealthFinding>  $findings  everything the current run found
     * @return int number of measurements mailed as open alerts
     */
    public function alert(array $findings): int
    {
        $this->collectMinor($findings);
        $this->announceResolved($findings);

        $open = $this->state->open();
        $due = $this->due($findings, $open);

        if ($due === [] || ! $this->mail->send('['.$this->highest($due).']', implode(', ', array_keys($due)), $this->body($due))) {
            return 0;
        }

        foreach ($due as $code => $lines) {
            $open[$code] = ['severity' => $this->highest([$code => $lines]), 'line' => $lines[0]->line(), 'mailed_at' => now()->getTimestamp()];
        }

        $this->state->keepOpen($open);
        $this->panel->notify(array_values(array_filter(array_merge(...array_values($due)), static fn (HealthFinding $finding): bool => $finding->severity === HealthFinding::P2)));

        return count($due);
    }

    /**
     * @param  list<HealthFinding>  $findings
     * @param  array<string, array{severity: string, line: string, mailed_at: int}>  $open
     * @return array<string, non-empty-list<HealthFinding>> P1 and P2 findings to mail now, keyed by measurement
     */
    private function due(array $findings, array $open): array
    {
        $grouped = [];

        foreach ($findings as $finding) {
            if ($finding->severity !== HealthFinding::P3) {
                $grouped[$finding->code][] = $finding;
            }
        }

        $repeatBefore = now()->subMinutes(config()->integer('ops_alert.repeat_after_minutes'))->getTimestamp();

        return array_filter($grouped, function (array $lines, string $code) use ($open, $repeatBefore): bool {
            $known = $open[$code] ?? null;
            $escalated = $known !== null && $known['severity'] !== HealthFinding::P1 && $this->highest([$code => $lines]) === HealthFinding::P1;

            return $known === null || $escalated || $known['mailed_at'] <= $repeatBefore;
        }, ARRAY_FILTER_USE_BOTH);
    }

    /**
     * @param  list<HealthFinding>  $findings
     */
    private function announceResolved(array $findings): void
    {
        // While the database is down most probes do not run, so their silence proves nothing.
        if (array_any($findings, static fn (HealthFinding $finding): bool => $finding->code === 'database')) {
            return;
        }

        $open = $this->state->open();
        $present = array_map(static fn (HealthFinding $finding): string => $finding->code, $findings);
        $resolved = array_diff_key($open, array_flip($present));

        if ($resolved === [] || ! $this->mail->send('[RESOLVED]', implode(', ', array_keys($resolved)), "No longer reported:\n".implode("\n", array_column($resolved, 'line')))) {
            return;
        }

        $this->state->keepOpen(array_diff_key($open, $resolved));
    }

    /**
     * @param  list<HealthFinding>  $findings
     */
    private function collectMinor(array $findings): void
    {
        $fresh = [];

        foreach ($findings as $finding) {
            if ($finding->severity === HealthFinding::P3 && $this->state->firstNoticeToday($finding->code)) {
                $this->state->collect($finding);
                $fresh[] = $finding;
            }
        }

        $this->panel->notify($fresh);
    }

    /**
     * @param  non-empty-array<string, non-empty-list<HealthFinding>>  $due
     */
    private function body(array $due): string
    {
        $all = array_merge(...array_values($due));
        $roots = array_values(array_filter($all, static fn (HealthFinding $finding): bool => in_array($finding->code, self::ROOT_CAUSES, true)));
        $lines = static fn (array $findings): string => implode("\n", array_map(static fn (HealthFinding $finding): string => $finding->line(), $findings));

        if ($roots === [] || count($roots) === count($all)) {
            return $lines($all);
        }

        return $lines($roots)."\n\nProbably caused by the above:\n".$lines(array_values(array_filter($all, static fn (HealthFinding $finding): bool => ! in_array($finding, $roots, true))));
    }

    /**
     * @param  array<string, list<HealthFinding>>  $grouped
     */
    private function highest(array $grouped): string
    {
        return array_any(array_merge(...array_values($grouped)), static fn (HealthFinding $finding): bool => $finding->severity === HealthFinding::P1) ? HealthFinding::P1 : HealthFinding::P2;
    }
}
