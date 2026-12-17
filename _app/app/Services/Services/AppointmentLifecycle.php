<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\AppointmentOutcome;
use App\Enums\AppointmentStatus;
use App\Enums\OrderStatus;
use App\Enums\UserStatus;
use App\Events\Services\AppointmentClosed;
use App\Exceptions\Services\AppointmentException;
use App\Mail\AppointmentMail;
use App\Models\Appointment;
use App\Models\InstallationTeam;
use App\Models\Order;
use App\Services\Audit\StaffActivity;
use App\Services\Messaging\AfterResponse;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\MemberNews;
use App\Services\Notifications\TeamEventAlerts;
use App\Settings\GeneralSettings;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Every appointment status change goes through here (HZM-22, HZM-23): the move must be on the allowed list, a cancellation or a
 * no-show needs a reason, confirming needs a team and a time, and each change is written to the history with who and why.
 * A team that is already busy (daily capacity or an overlapping visit) refuses unless the admin gives a reason (HZM-18).
 */
final readonly class AppointmentLifecycle
{
    public function __construct(private AppointmentSettings $settings, private GeneralSettings $general, private ShopHours $hours) {}

    /**
     * @param  int|null  $minutes  the visit's length when the admin sets it; otherwise it keeps its length or takes the kind's (HZM-19)
     *
     * @throws AppointmentException
     */
    public function transition(Appointment $appointment, string $to, string $actorType, ?int $actorId, ?string $reason = null, ?int $teamId = null, ?CarbonInterface $start = null, ?string $overrideReason = null, ?int $minutes = null): Appointment
    {
        $reason = $reason === null || trim($reason) === '' ? null : trim($reason);
        $overrideReason = $overrideReason === null || trim($overrideReason) === '' ? null : trim($overrideReason);

        $event = $to;

        $updated = DB::transaction(function () use ($appointment, $to, $actorType, $actorId, $reason, $teamId, $start, $overrideReason, $minutes, &$event): Appointment {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if ($locked->version !== $appointment->version) {
                throw AppointmentException::changedMeanwhile();
            }

            $from = $locked->status;

            if (! in_array($to, config()->array('appointments.transitions')[$from] ?? [], true)) {
                throw AppointmentException::transitionNotAllowed($from, $to);
            }

            if (in_array($to, config()->array('appointments.reason_required_for'), true) && $reason === null) {
                throw AppointmentException::reasonRequired();
            }

            $changes = ['status' => $to];

            if (in_array($to, [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value], true)) {
                $changes = [...$changes, ...$this->schedule($locked, $teamId ?? $locked->installation_team_id, $start ?? $locked->scheduled_start_at, $overrideReason, $minutes)];
            }

            $event = $this->noticeOf($to, $locked->scheduled_start_at, $changes['scheduled_start_at'] ?? null);
            $before = $this->scheduleOf($locked);
            $locked->forceFill([...$changes, 'version' => $locked->version + 1])->save();
            $this->record($locked, $from, $to, $actorType, $actorId, $reason ?? $overrideReason, $this->scheduleChange($before, $locked));
            app(StaffActivity::class)->record($actorId, 'appointment', 'status_changed', 'Appointment status changed', ['appointment' => $locked->public_id, 'from' => $from, 'to' => $to, 'team' => $locked->installation_team_id, 'actor_type' => $actorType, 'reason' => $reason ?? $overrideReason], $locked);

            return $locked;
        });

        // Mail and the order release wait for the outermost commit: an outer transaction that rolls back must not leave a sent mail or a lifted hold behind.
        DB::afterCommit(function () use ($updated, $to, &$event): void {
            if (in_array($to, [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value, AppointmentStatus::Cancelled->value], true)) {
                $this->notify($updated, $event);
                app(AppointmentSms::class)->status($updated, match ($event) {
                    AppointmentStatus::Rescheduled->value => 'rescheduled',
                    AppointmentStatus::Cancelled->value => 'cancelled',
                    default => 'confirmed',
                });

                if ($to !== AppointmentStatus::Cancelled->value) {
                    app(TeamEventAlerts::class)->appointmentAssigned($updated);
                }
            }

            if (in_array($to, [AppointmentStatus::Completed->value, AppointmentStatus::Cancelled->value], true)) {
                event(new AppointmentClosed($updated));
            }
        });

        return $updated;
    }

    /**
     * The customer cancels their own appointment, until the cut-off before the visit (HZM-25).
     *
     * @throws AppointmentException
     */
    public function cancelByCustomer(Appointment $appointment, int $userId): Appointment
    {
        $this->assertOwner($appointment, $userId);

        if ($appointment->scheduled_start_at !== null && now()->addHours($this->settings->cancelCutoffHours())->greaterThan($appointment->scheduled_start_at)) {
            throw AppointmentException::tooLateToCancel();
        }

        return $this->transition($appointment, AppointmentStatus::Cancelled->value, 'customer', $userId, 'cancelled_by_customer');
    }

    /**
     * The customer asks for another day: the visit goes back to "requested" with the new preference and the old time is dropped, so
     * the admin confirms a new time (HZM-25). Same cut-off and lead time as a new request.
     *
     * @throws AppointmentException
     */
    public function requestReschedule(Appointment $appointment, int $userId, string $date, string $slot): Appointment
    {
        $this->assertOwner($appointment, $userId);

        if (! in_array($appointment->status, [AppointmentStatus::Requested->value, AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value], true)) {
            throw AppointmentException::transitionNotAllowed($appointment->status, AppointmentStatus::Requested->value);
        }

        if ($appointment->scheduled_start_at !== null && now()->addHours($this->settings->cancelCutoffHours())->greaterThan($appointment->scheduled_start_at)) {
            throw AppointmentException::tooLateToCancel();
        }

        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($day === false || $day->format('Y-m-d') !== $date) {
            throw AppointmentException::invalidDate();
        }

        if (! array_key_exists($slot, config()->array('appointments.slot_start_hour'))) {
            throw AppointmentException::invalidSlot($slot);
        }

        app(AppointmentRequests::class)->assertPreference($date, $slot);

        $updated = DB::transaction(function () use ($appointment, $date, $slot, $userId): Appointment {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if ($locked->version !== $appointment->version) {
                throw AppointmentException::changedMeanwhile();
            }

            $from = $locked->status;
            $before = $this->scheduleOf($locked);
            $locked->forceFill(['status' => AppointmentStatus::Requested->value, 'preferred_date' => $date, 'preferred_slot' => $slot, 'scheduled_start_at' => null, 'scheduled_end_at' => null, 'version' => $locked->version + 1])->save();
            $this->record($locked, $from, AppointmentStatus::Requested->value, 'customer', $userId, 'reschedule_requested', $this->scheduleChange($before, $locked));

            return $locked;
        });

        // The customer hears that the new wish arrived; the confirmed time follows from the admin (HZM-24).
        DB::afterCommit(fn () => $this->notify($updated, AppointmentStatus::Requested->value));

        return $updated;
    }

    /**
     * After a no-show the same visit can be planned again: a new request with the same customer, address and order, waiting
     * for a time (services-appointments.md boundary "Müşteri yerinde değil").
     *
     * @throws AppointmentException
     */
    public function rebook(Appointment $appointment, int $actorId): Appointment
    {
        if ($appointment->status !== AppointmentStatus::NoShow->value) {
            throw AppointmentException::transitionNotAllowed($appointment->status, AppointmentStatus::Requested->value);
        }

        return DB::transaction(function () use ($appointment, $actorId): Appointment {
            $next = new Appointment($appointment->only(['kind', 'user_id', 'order_id', 'contact_name', 'contact_phone', 'contact_email', 'address_snapshot', 'province_id', 'district_id', 'party_size', 'note', 'locale', 'interests']));
            $next->forceFill(['status' => AppointmentStatus::Requested->value, 'version' => 1])->save();
            $this->record($next, null, AppointmentStatus::Requested->value, 'admin', $actorId, 'rebooked_after_no_show:'.$appointment->public_id);

            return $next;
        });
    }

    /**
     * What would stop this visit from being planned like this, without saving anything: the same rules the confirmation
     * applies.
     *
     * @return list<string> reason codes of AppointmentException
     */
    public function previewBlockers(Appointment $appointment, int $teamId, CarbonInterface $start, ?int $minutes): array
    {
        $team = InstallationTeam::query()->find($teamId);

        if ($team === null || ! $team->is_active) {
            return [AppointmentException::teamRequired()->reason];
        }

        return array_map(static fn (AppointmentException $blocker): string => $blocker->reason, $this->blockers($appointment, $team, $start, $this->endOf($appointment, $start, $minutes)));
    }

    /**
     * Which message a change sends. The status machine alternates between "confirmed" and "rescheduled", so a visit moved a
     * second time is "confirmed" again: what the customer hears follows whether the time they were told has changed.
     */
    private function noticeOf(string $to, ?CarbonInterface $before, ?CarbonInterface $after): string
    {
        if (! in_array($to, [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value], true)) {
            return $to;
        }

        return $before instanceof CarbonInterface && $after instanceof CarbonInterface && ! $before->equalTo($after) ? AppointmentStatus::Rescheduled->value : AppointmentStatus::Confirmed->value;
    }

    private function notify(Appointment $appointment, string $event): void
    {
        app(MemberNews::class)->appointment($appointment, $event, $event.'-'.$appointment->version);

        if ($appointment->contact_email === null) {
            return;
        }

        AfterResponse::run(static function () use ($appointment, $event): void {
            try {
                Mail::to($appointment->contact_email)->send(MessageKey::tag(new AppointmentMail($appointment, $event), MessageKey::of('appointment', 'appointment', $appointment->public_id, $event.'-'.$appointment->version, 'mail')));
            } catch (Throwable $exception) {
                // The change is saved; a mail failure must not undo it or stop what follows.
                report($exception);
            }
        });
    }

    /**
     * Notes how a visit ended for the shop: a quote was given, the customer ordered, or no sale (HZM-30). Only a visit that happened
     * or is under way has an outcome; it is a note, not a status change, so it is written to the history with its own reason.
     * "Order placed" names the order it led to; the visit's own order (which holds production) is left alone.
     *
     * @throws AppointmentException
     */
    public function recordOutcome(Appointment $appointment, string $outcome, int $actorId, ?int $orderId = null): Appointment
    {
        if (! in_array($outcome, AppointmentOutcome::values(), true) || ! in_array($appointment->status, [AppointmentStatus::Confirmed->value, AppointmentStatus::InProgress->value, AppointmentStatus::Completed->value], true)) {
            throw AppointmentException::transitionNotAllowed($appointment->status, 'outcome:'.$outcome);
        }

        $orderId = $outcome === AppointmentOutcome::OrderPlaced->value ? $orderId : null;

        if ($outcome === AppointmentOutcome::OrderPlaced->value && ($orderId === null || ! DB::table('orders')->where('id', $orderId)->exists())) {
            throw AppointmentException::orderRequired();
        }

        return DB::transaction(function () use ($appointment, $outcome, $actorId, $orderId): Appointment {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if ($locked->version !== $appointment->version) {
                throw AppointmentException::changedMeanwhile();
            }

            $locked->forceFill(['outcome' => $outcome, 'outcome_order_id' => $orderId, 'version' => $locked->version + 1])->save();
            $this->record($locked, $locked->status, $locked->status, 'admin', $actorId, 'outcome:'.$outcome);

            return $locked;
        });
    }

    /**
     * @param  array<string, CarbonInterface|int|null>  $schedule  from_start_at, to_start_at, from_team_id, to_team_id when the change moved the visit
     */
    public function record(Appointment $appointment, ?string $from, string $to, string $actorType, ?int $actorId, ?string $reason, array $schedule = []): void
    {
        DB::table('appointment_status_history')->insert(['appointment_id' => $appointment->id, 'from_status' => $from, 'to_status' => $to, 'actor_type' => $actorType, 'actor_id' => $actorId, 'reason' => $reason === null ? null : mb_substr($reason, 0, 500), 'created_at' => now(), ...$schedule]);
    }

    /**
     * @return array{start: CarbonInterface|null, team: int|null}
     */
    private function scheduleOf(Appointment $appointment): array
    {
        return ['start' => $appointment->scheduled_start_at, 'team' => $appointment->installation_team_id];
    }

    /**
     * The old and new visit time and team for the history row; empty when the change left both as they were.
     *
     * @param  array{start: CarbonInterface|null, team: int|null}  $before
     * @return array<string, CarbonInterface|int|null>
     */
    private function scheduleChange(array $before, Appointment $after): array
    {
        $now = $this->scheduleOf($after);

        if ($before['start']?->getTimestamp() === $now['start']?->getTimestamp() && $before['team'] === $now['team']) {
            return [];
        }

        return ['from_start_at' => $before['start'], 'to_start_at' => $now['start'], 'from_team_id' => $before['team'], 'to_team_id' => $now['team']];
    }

    private function assertOwner(Appointment $appointment, int $userId): void
    {
        if ($appointment->user_id !== $userId) {
            throw AppointmentException::notYours();
        }
    }

    /**
     * @return array{installation_team_id: int, scheduled_start_at: CarbonInterface, scheduled_end_at: CarbonInterface}
     */
    private function schedule(Appointment $appointment, ?int $teamId, ?CarbonInterface $start, ?string $overrideReason, ?int $minutes): array
    {
        if ($teamId === null || ! $start instanceof CarbonInterface) {
            throw AppointmentException::teamRequired();
        }

        // The team row is locked for the rest of the transaction, so two confirmations cannot both see it free and double-book it.
        $team = InstallationTeam::query()->lockForUpdate()->find($teamId);

        if ($team === null || ! $team->is_active) {
            throw AppointmentException::teamRequired();
        }

        // A visit that moves keeps the length it had; the admin may set another one (HZM-19).
        $end = $this->endOf($appointment, $start, $minutes);

        if ($overrideReason === null) {
            $blocker = $this->blockers($appointment, $team, $start, $end)[0] ?? null;

            if ($blocker instanceof AppointmentException) {
                throw $blocker;
            }
        }

        return ['installation_team_id' => $team->id, 'scheduled_start_at' => $start, 'scheduled_end_at' => $end];
    }

    /**
     * Every rule a written reason lets staff pass, for the slot as it would be booked: one reason passes them all, so the
     * person who writes it sees all of them.
     *
     * @return list<string> failure codes of {@see AppointmentException}
     */
    public function overridableBlockers(Appointment $appointment, int $teamId, CarbonInterface $start): array
    {
        $team = InstallationTeam::query()->find($teamId);

        return $team === null ? [] : array_map(static fn (AppointmentException $blocker): string => $blocker->reason, $this->blockers($appointment, $team, $start, $this->endOf($appointment, $start, null)));
    }

    private function endOf(Appointment $appointment, CarbonInterface $start, ?int $minutes): CarbonInterface
    {
        $kept = $appointment->scheduled_start_at === null || $appointment->scheduled_end_at === null ? null : (int) $appointment->scheduled_start_at->diffInMinutes($appointment->scheduled_end_at);

        return $start->copy()->addMinutes(max(1, min($minutes ?? $kept ?? $this->settings->slotMinutes($appointment->kind), config()->integer('appointments.max_duration_minutes'))));
    }

    /**
     * @return list<AppointmentException>
     */
    private function blockers(Appointment $appointment, InstallationTeam $team, CarbonInterface $start, CarbonInterface $end): array
    {
        $blockers = [];

        // An installation gets its day only once the goods are packed (URT-32).
        if ($appointment->kind === 'installation' && $appointment->order_id !== null && Order::query()->whereKey($appointment->order_id)->whereIn('status', OrderStatus::unpackedValues())->exists()) {
            $blockers[] = AppointmentException::orderNotPacked();
        }

        // Working hours and holidays hold for the admin too, like a busy team (HZM-16, HZM-18).
        if (! $this->hours->covers($start, $end)) {
            $blockers[] = AppointmentException::outsideWorkingHours();
        }

        if ($this->isBusy($appointment, $team, $start, $end)) {
            $blockers[] = AppointmentException::teamBusy();
        } elseif ($this->isTooClose($appointment, $team, $start, $end)) {
            $blockers[] = AppointmentException::travelGap();
        }

        // Somebody has to see the visit on the crew screen, which shows a team's visits to its members only (AP-01).
        if (in_array($appointment->kind, config()->array('appointments.area_kinds'), true) && ! $this->hasActiveMember($team)) {
            $blockers[] = AppointmentException::teamWithoutMembers();
        }

        // A team that lists its districts is asked about a visit in another one (B-008 a); the staff member may still write why.
        if (! $team->covers($appointment->district_id)) {
            $blockers[] = AppointmentException::teamOutsideArea();
        }

        return $blockers;
    }

    private function isBusy(Appointment $appointment, InstallationTeam $team, CarbonInterface $start, CarbonInterface $end): bool
    {
        $timezone = $this->general->timezone;
        $dayStart = $start->copy()->setTimezone($timezone)->startOfDay()->utc();
        $others = $this->otherVisits($appointment, $team);

        $sameDay = (clone $others)->where('scheduled_start_at', '>=', $dayStart)->where('scheduled_start_at', '<', $dayStart->copy()->addDay())->count();

        if ($sameDay >= $team->daily_capacity) {
            return true;
        }

        return (clone $others)->where('scheduled_start_at', '<', $end)->where('scheduled_end_at', '>', $start)->exists();
    }

    /**
     * Whether another visit of the team ends or starts closer to this one than the travel buffer allows.
     */
    private function isTooClose(Appointment $appointment, InstallationTeam $team, CarbonInterface $start, CarbonInterface $end): bool
    {
        $buffer = $this->settings->travelBufferMinutes();

        return $buffer > 0 && $this->otherVisits($appointment, $team)
            ->where('scheduled_start_at', '<', $end->copy()->addMinutes($buffer))->where('scheduled_end_at', '>', $start->copy()->subMinutes($buffer))->exists();
    }

    private function otherVisits(Appointment $appointment, InstallationTeam $team): Builder
    {
        return DB::table('appointments')->where('installation_team_id', $team->id)->where('id', '<>', $appointment->id)->whereIn('status', config()->array('appointments.busy_statuses'));
    }

    private function hasActiveMember(InstallationTeam $team): bool
    {
        return DB::table('installation_team_members as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.installation_team_id', $team->id)
            ->where('u.status', UserStatus::Active->value)->whereNull('u.anonymized_at')->exists();
    }
}
