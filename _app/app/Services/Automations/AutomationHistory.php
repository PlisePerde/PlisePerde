<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Contracts\AutomationInterface;
use App\Services\Localization\ShopClock;
use App\Settings\AutomationSettings;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What an automation did lately, what still waits and when its steps fire (docs/06-panels/blueprints/admin-automation.md,
 * BA-02…BA-04). No recipient is read.
 */
final readonly class AutomationHistory
{
    private const int ROWS = 50;

    /** The cards whose runner writes one `automation_runs` row per step. */
    private const array WITH_RUNS = ['abandoned_cart', 'bank_transfer_reminder'];

    public function __construct(private ShopClock $clock, private AutomationSettings $settings) {}

    public function keepsRuns(AutomationInterface $automation): bool
    {
        return in_array($automation->key(), self::WITH_RUNS, true);
    }

    /**
     * @return list<array{when: string, step: string, channel: string, result: string, reason: string}>
     */
    public function latest(AutomationInterface $automation, bool $onlyFailed): array
    {
        return array_values(DB::table('automation_runs')->where('automation_key', $automation->runKey())
            ->when($onlyFailed, static fn ($query) => $query->where('status', 'failed'))
            ->orderByDesc('scheduled_at')->orderByDesc('id')->limit(self::ROWS)
            ->get(['step_no', 'channel', 'status', 'skip_reason', 'scheduled_at', 'executed_at', 'attempt_count'])
            ->map(fn (stdClass $run): array => [
                'when' => $this->clock->panelDateTime((string) ($run->executed_at ?? $run->scheduled_at)),
                'step' => (string) $run->step_no,
                'channel' => (string) __('admin_automation.ch.'.$run->channel),
                'result' => (string) __('order_ops.automation.results.'.$run->status),
                'reason' => $this->reason($run),
            ])->all());
    }

    public function waiting(AutomationInterface $automation): int
    {
        return DB::table('automation_runs')->where('automation_key', $automation->runKey())->where('status', 'scheduled')->count();
    }

    /**
     * The latest moment the automation left a trace: a run row, else a logged message.
     */
    public function lastRun(AutomationInterface $automation): ?string
    {
        $moment = DB::table('automation_runs')->where('automation_key', $automation->runKey())->max('executed_at');

        if ($moment === null && $automation->templateKey() !== null) {
            $moment = DB::table('message_logs')->where('template_key', $automation->templateKey())->max('queued_at');
        }

        return $moment === null ? null : $this->clock->panelDateTime((string) $moment);
    }

    /**
     * When the steps fire, from the settings; null when the card has no timetable of its own.
     */
    public function timing(string $key): ?string
    {
        $hours = static fn (?array $offsets): ?string => $offsets === null || $offsets === [] ? null : (string) __('order_ops.automation.timing_hours', ['hours' => implode(', ', array_map(strval(...), $offsets))]);

        return match ($key) {
            'abandoned_cart' => $hours($this->settings->abandoned_cart_offsets_hours),
            'bank_transfer_reminder' => $hours($this->settings->bank_transfer_reminder_offsets_hours),
            'review_invite' => (string) __('order_ops.automation.timing_days', ['days' => $this->settings->review_invite_delay_days]),
            default => null,
        };
    }

    private function reason(stdClass $run): string
    {
        if ($run->status === 'failed') {
            return (string) __('order_ops.automation.'.($run->skip_reason === RunRetryPolicy::PERMANENT ? 'permanent' : 'temporary'), ['attempts' => (int) $run->attempt_count]);
        }

        if ($run->skip_reason === null) {
            return '—';
        }

        $key = 'order_ops.automation.reasons.'.$run->skip_reason;

        return trans()->has($key) ? (string) __($key) : (string) $run->skip_reason;
    }
}
