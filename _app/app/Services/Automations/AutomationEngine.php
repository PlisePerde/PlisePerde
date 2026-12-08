<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Contracts\StepAutomation;
use App\Data\Automations\AutomationStep;
use App\Exceptions\Messaging\DeliveryDeferredException;
use App\Exceptions\Messaging\PermanentDeliveryException;
use App\Services\Database\UniqueInsert;
use App\Services\Messaging\ConsentGate;
use App\Services\Messaging\MessageLogWriter;
use App\Settings\AutomationSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;
use Throwable;

/**
 * Runs the steps of a {@see StepAutomation} through the one pipeline of docs/03-domain/automations.md: dedupe claim (OTM-04), condition
 * re-check (OTM-03), consent and quiet-hour gate (OTM-10, OTM-12), delivery, retry with growing waits (OTM-16) and the run record.
 * A step that failed is tried again once its wait (`automations.retry_backoff_minutes`) has passed; a permanent failure never is.
 */
final readonly class AutomationEngine
{
    public const string PERMANENT = RunRetryPolicy::PERMANENT;

    public function __construct(private ConsentGate $gate, private AutomationSettings $settings, private RunRetryPolicy $retries) {}

    public function run(StepAutomation $automation, CarbonImmutable $now): int
    {
        if (! $this->isOn($automation)) {
            return 0;
        }

        $sent = 0;

        foreach ($automation->dueSteps($now) as $step) {
            if ($this->process($automation, $step, $now)) {
                $sent++;
            }
        }

        return $sent;
    }

    public function isOn(StepAutomation $automation): bool
    {
        return (bool) ($this->settings->{$automation->settingName().'_enabled'} ?? false);
    }

    private function process(StepAutomation $automation, AutomationStep $step, CarbonImmutable $now): bool
    {
        $existing = DB::table('automation_runs')->where('dedupe_key', $step->dedupeKey)->first();

        if ($existing instanceof stdClass && ! $this->retries->canRetry($existing, $now)) {
            return false;
        }

        if (! $automation->stillApplies($step)) {
            $this->record($automation, $step, $existing, 'skipped', 'condition_changed', $now);

            return false;
        }

        $decision = $automation->kind() === 'commercial' ? $this->gate->commercial($step->channel, $step->recipientKey, $now, $step->timezone) : $this->gate->transactional($step->channel, $step->recipientKey, $now, $step->timezone);

        if (! $decision->allowed) {
            $this->record($automation, $step, $existing, 'skipped', $decision->reason, $now);

            return false;
        }

        if ($decision->sendAt instanceof CarbonImmutable) {
            return false;
        }

        $runId = $this->record($automation, $step, $existing, 'scheduled', null, $now);

        if ($runId === null) {
            return false;
        }

        $delivered = $this->deliver($automation, $step, $runId, (int) ($existing->attempt_count ?? 0), $now);

        if (DB::table('automation_runs')->where('id', $runId)->exists()) {
            app(MessageLogWriter::class)->linkToRun($step->dedupeKey, $runId);
        }

        return $delivered;
    }

    private function deliver(StepAutomation $automation, AutomationStep $step, int $runId, int $previousAttempts, CarbonImmutable $now): bool
    {
        try {
            $automation->deliver($step);
        } catch (DeliveryDeferredException) {
            // Quiet hours began between the engine's own check and the send: the step is not a try. A first run is withdrawn so the next run starts it fresh; a run that failed before keeps its earlier count and its wait.
            $previousAttempts === 0
                ? DB::table('automation_runs')->where('id', $runId)->delete()
                : DB::table('automation_runs')->where('id', $runId)->update(['status' => 'failed', 'skip_reason' => null, 'attempt_count' => $previousAttempts, 'executed_at' => $now]);

            return false;
        } catch (PermanentDeliveryException) {
            DB::table('automation_runs')->where('id', $runId)->update(['status' => 'failed', 'skip_reason' => self::PERMANENT, 'attempt_count' => $previousAttempts + 1, 'executed_at' => $now]);

            return false;
        } catch (Throwable $exception) {
            report($exception);
            DB::table('automation_runs')->where('id', $runId)->update(['status' => 'failed', 'skip_reason' => null, 'attempt_count' => $previousAttempts + 1, 'executed_at' => $now]);

            return false;
        }

        DB::table('automation_runs')->where('id', $runId)->update(['status' => 'sent', 'skip_reason' => null, 'attempt_count' => $previousAttempts + 1, 'executed_at' => $now]);

        return true;
    }

    private function record(StepAutomation $automation, AutomationStep $step, ?stdClass $existing, string $status, ?string $reason, CarbonImmutable $now): ?int
    {
        if ($existing instanceof stdClass && $status === 'scheduled') {
            // Taking a step up again is one conditional update: when two runners read the same failed or stuck row, only one wins it.
            $claimed = DB::table('automation_runs')->where('id', $existing->id)->where('status', $existing->status)->where('scheduled_at', $existing->scheduled_at)
                ->update(['status' => 'scheduled', 'skip_reason' => null, 'scheduled_at' => $now]);

            return $claimed === 1 ? (int) $existing->id : null;
        }

        if ($existing instanceof stdClass) {
            DB::table('automation_runs')->where('id', $existing->id)->update(['status' => $status, 'skip_reason' => $reason, 'executed_at' => $now]);

            return (int) $existing->id;
        }

        $inserted = UniqueInsert::attempt('automation_runs', [
            'automation_key' => $automation->key(), 'step_no' => $step->stepNo, 'dedupe_key' => $step->dedupeKey, 'order_id' => $step->orderId, 'user_id' => $step->userId,
            'subject_key' => $step->subjectKey, 'channel' => $step->channel, 'status' => $status, 'skip_reason' => $reason, 'scheduled_at' => $now, 'executed_at' => $status === 'scheduled' ? null : $now,
        ]);

        return $inserted ? (int) DB::table('automation_runs')->where('dedupe_key', $step->dedupeKey)->value('id') : null;
    }
}
