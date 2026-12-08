<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Data\Automations\RecoveryCode;
use App\Data\Messaging\GateDecision;
use App\Enums\CartStatus;
use App\Exceptions\Messaging\PermanentDeliveryException;
use App\Models\Cart;
use App\Services\Database\UniqueInsert;
use App\Services\Messaging\ConsentGate;
use App\Services\Messaging\MessageLogWriter;
use App\Services\Messaging\RecipientTimezone;
use App\Settings\AutomationSettings;
use App\Settings\MessagingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;
use Throwable;

/**
 * Sends the abandoned-checkout series (OTM-30…35). Each step is claimed through its dedupe key before sending, so a second scheduler run
 * cannot repeat it (OTM-04); if several steps are overdue only the latest one goes out. A step goes out on the first channel of
 * `abandoned_cart_channel_order` that has a contact detail, a working driver and the person's permission; the consent gate decides and a
 * refusal is recorded as a skip with its reason (OTM-35). A channel that cannot carry the message for good hands over to the next one;
 * a temporary failure keeps the step and tries it again after the growing waits of {@see RunRetryPolicy} (OTM-16).
 */
final readonly class AbandonedCartRunner
{
    private const string KEY = 'abandoned_checkout';

    private const int BATCH = 200;

    private const string NO_CONTACT = 'no_contact';

    private const string NO_FALLBACK = 'skip';

    public function __construct(
        private AutomationSettings $settings,
        private AbandonedCartTargets $targets,
        private AbandonedCartDelivery $delivery,
        private AbandonedCartCode $codes,
        private RunRetryPolicy $retries,
        private ConsentGate $gate,
        private RecipientTimezone $zones,
        private MessagingSettings $messaging,
    ) {}

    public function run(): int
    {
        $offsets = $this->offsets();

        if (! $this->settings->abandoned_cart_enabled || $offsets === []) {
            return 0;
        }

        $sent = 0;
        $rows = DB::table('abandoned_checkouts')->where('status', 'open')->where(static function ($query): void {
            $query->whereNotNull('contact_email')->orWhereNotNull('contact_phone');
        })->where('last_activity_at', '<=', now()->subHours($offsets[0]));

        // Every open row is visited (in batches), so a pile of old rows can never keep a newer abandoned cart out of the run.
        foreach ($rows->lazyById(self::BATCH) as $row) {
            if ($this->process($row, $offsets)) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * @param  list<int>  $offsets
     */
    private function process(stdClass $row, array $offsets): bool
    {
        $cart = Cart::query()->whereKey($row->cart_id)->first();

        if (! $cart instanceof Cart || $cart->status !== CartStatus::Active || ! $cart->items()->exists()) {
            $this->codes->close((int) $row->cart_id);
            DB::table('abandoned_checkouts')->where('id', $row->id)->update(['status' => $cart instanceof Cart && $cart->status === CartStatus::Converted ? 'recovered' : 'expired', 'updated_at' => now()]);

            return false;
        }

        $now = CarbonImmutable::now();
        $activity = CarbonImmutable::parse($row->last_activity_at, 'UTC');
        $due = [];

        foreach ($offsets as $index => $hours) {
            if ($activity->addHours($hours)->lessThanOrEqualTo($now)) {
                $due[$index + 1] = $this->dedupeKey($cart->id, $activity, $index + 1);
            }
        }

        $open = [];
        $unfinished = false;

        foreach ($due as $step => $key) {
            $run = DB::table('automation_runs')->where('dedupe_key', $key)->first();
            $unfinished = $unfinished || ! $run instanceof stdClass || ! $this->retries->isFinished($run);

            if (! $run instanceof stdClass || $this->retries->canRetry($run, $now)) {
                $open[$step] = ['key' => $key, 'run' => $run];
            }
        }

        if ($open === []) {
            // Every step of the series is done for good: close the row so it stops being read on each run (it reopens if the visitor comes back).
            if (count($due) === count($offsets) && ! $unfinished) {
                DB::table('abandoned_checkouts')->where('id', $row->id)->where('status', 'open')->update(['status' => 'expired', 'updated_at' => now()]);
            }

            return false;
        }

        $step = array_key_last($open);

        foreach ($open as $earlier => $entry) {
            if ($earlier !== $step) {
                $this->cancel($cart, $entry['key'], $earlier, $entry['run']);
            }
        }

        return $this->send($row, $cart, $step, $open[$step]['key'], $open[$step]['run'], $now);
    }

    private function send(stdClass $row, Cart $cart, int $step, string $dedupeKey, ?stdClass $existing, CarbonImmutable $now): bool
    {
        $eligible = [];
        $reason = self::NO_CONTACT;
        $deferred = false;
        $zone = $this->zones->forUser($cart->user_id);
        $targets = $this->targets->for($row);

        // `messaging.channel_fallback` = skip: only the first channel the person can be reached on, with no hand-over (BLD-42, BLD-43).
        if ($this->messaging->channel_fallback === self::NO_FALLBACK) {
            $targets = array_slice($targets, 0, 1);
        }

        foreach ($targets as $target) {
            $decision = $this->gate->commercial($target->channel, $target->recipientKey, $now, $zone);

            if ($decision->allowed && ! $decision->sendAt instanceof CarbonImmutable) {
                $eligible[] = $target;
            } elseif ($decision->allowed) {
                $deferred = true;
            } else {
                $reason = $reason === self::NO_CONTACT ? $this->reasonOf($decision) : $reason;
            }
        }

        if ($eligible === []) {
            // A message held back by quiet hours is not a refusal: it stays open and goes out when the hours end.
            if (! $deferred) {
                $this->record($cart, $dedupeKey, $step, $existing, 'skipped', $reason, $this->channelOf($row), $now);
            }

            return false;
        }

        $runId = $this->record($cart, $dedupeKey, $step, $existing, 'scheduled', null, $eligible[0]->channel, $now);

        if ($runId === null) {
            return false;
        }

        $code = $this->codes->forStep($row, $step, $now);
        $attempts = (int) ($existing->attempt_count ?? 0) + 1;

        $delivered = $this->deliverFirst($cart, $eligible, $code, $runId, $dedupeKey, $attempts, $now);
        app(MessageLogWriter::class)->linkToRun($dedupeKey, $runId);

        return $delivered;
    }

    /**
     * @param  list<AbandonedCartTarget>  $eligible
     */
    private function deliverFirst(Cart $cart, array $eligible, ?RecoveryCode $code, int $runId, string $dedupeKey, int $attempts, CarbonImmutable $now): bool
    {
        foreach ($eligible as $target) {
            try {
                $this->delivery->deliver($cart, $target, $code, $runId, $dedupeKey);
            } catch (PermanentDeliveryException) {
                continue;
            } catch (Throwable $exception) {
                report($exception);
                DB::table('automation_runs')->where('id', $runId)->update(['status' => 'failed', 'skip_reason' => null, 'channel' => $target->channel, 'attempt_count' => $attempts, 'executed_at' => $now]);

                return false;
            }

            DB::table('automation_runs')->where('id', $runId)->update(['status' => 'sent', 'skip_reason' => null, 'channel' => $target->channel, 'attempt_count' => $attempts, 'executed_at' => $now]);

            return true;
        }

        DB::table('automation_runs')->where('id', $runId)->update(['status' => 'failed', 'skip_reason' => RunRetryPolicy::PERMANENT, 'attempt_count' => $attempts, 'executed_at' => $now]);

        return false;
    }

    private function cancel(Cart $cart, string $dedupeKey, int $step, ?stdClass $existing): void
    {
        $this->record($cart, $dedupeKey, $step, $existing, 'cancelled', null, 'email', CarbonImmutable::now());
    }

    /**
     * Writes the run of a step: a new row, or the conditional take-over of a failed or stuck one (when two runners read the same row, only one wins it).
     */
    private function record(Cart $cart, string $dedupeKey, int $step, ?stdClass $existing, string $status, ?string $reason, string $channel, CarbonImmutable $now): ?int
    {
        if ($existing instanceof stdClass) {
            $claimed = DB::table('automation_runs')->where('id', $existing->id)->where('status', $existing->status)->where('scheduled_at', $existing->scheduled_at)
                ->update(['status' => $status, 'skip_reason' => $reason, 'channel' => $channel, 'scheduled_at' => $status === 'scheduled' ? $now : $existing->scheduled_at, 'executed_at' => $status === 'scheduled' ? $existing->executed_at : $now]);

            return $claimed === 1 ? (int) $existing->id : null;
        }

        $inserted = UniqueInsert::attempt('automation_runs', [
            'automation_key' => self::KEY, 'step_no' => $step, 'dedupe_key' => $dedupeKey, 'cart_id' => $cart->id, 'user_id' => $cart->user_id,
            'subject_key' => 'cart:'.$cart->id, 'channel' => $channel, 'status' => $status, 'skip_reason' => $reason, 'scheduled_at' => $now, 'executed_at' => $status === 'scheduled' ? null : $now,
        ]);

        return $inserted ? (int) DB::table('automation_runs')->where('dedupe_key', $dedupeKey)->value('id') : null;
    }

    private function channelOf(stdClass $row): string
    {
        return $this->targets->for($row)[0]->channel ?? 'email';
    }

    private function reasonOf(GateDecision $decision): string
    {
        return $decision->reason ?? self::NO_CONTACT;
    }

    private function dedupeKey(int $cartId, CarbonImmutable $activity, int $step): string
    {
        return self::KEY.':cart:'.$cartId.':'.$activity->getTimestamp().':'.$step;
    }

    /**
     * @return list<int>
     */
    private function offsets(): array
    {
        $hours = array_values(array_filter(array_map(intval(...), $this->settings->abandoned_cart_offsets_hours), static fn (int $hour): bool => $hour > 0));
        sort($hours);

        return $hours;
    }
}
