<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\PriceMatrixStatus;
use App\Enums\UserStatus;
use App\Exceptions\Pricing\PriceMatrixImportException;
use App\Models\PriceMatrix;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Putting a draft price table in force at a chosen later time (AH-05, ADR 0321). The same checks as an activation by hand run at
 * that moment, with the right of the person who scheduled it checked again; a table that cannot go into force stays a draft, the
 * schedule is dropped and that person is told.
 */
final readonly class ScheduledPriceActivation
{
    public function __construct(private PriceMatrixActivator $activator, private PriceMatrixDiff $diff, private PriceImportProblems $problems, private AuditLogger $audit, private StaffInbox $inbox) {}

    /**
     * @return bool false when the table is no longer a draft or the time has already passed
     */
    public function schedule(PriceMatrix $matrix, CarbonInterface $at, User $actor): bool
    {
        if (! $at->isFuture() || ! $this->write($matrix->id, ['activate_at' => $at->copy()->utc(), 'activation_scheduled_by_user_id' => $actor->id])) {
            return false;
        }

        $this->audit->record('pricing', 'activation_scheduled', 'Price table activation scheduled', ['price_matrix' => $matrix->code_key, 'activate_at' => $at->copy()->utc()->toIso8601String()], $matrix, $actor);

        return true;
    }

    public function cancel(PriceMatrix $matrix, User $actor): bool
    {
        if (! $this->write($matrix->id, ['activate_at' => null, 'activation_scheduled_by_user_id' => null])) {
            return false;
        }

        $this->audit->record('pricing', 'activation_schedule_cancelled', 'Price table activation schedule cancelled', ['price_matrix' => $matrix->code_key], $matrix, $actor);

        return true;
    }

    /**
     * @return int tables put in force
     */
    public function activateDue(): int
    {
        $activated = 0;

        foreach (PriceMatrix::query()->whereNotNull('activate_at')->where('activate_at', '<=', now())->where('status', PriceMatrixStatus::Draft)->orderBy('activate_at')->orderBy('id')->get() as $matrix) {
            $activated += $this->activateOne($matrix) ? 1 : 0;
        }

        return $activated;
    }

    private function activateOne(PriceMatrix $matrix): bool
    {
        $scheduler = User::query()->find((int) DB::table('price_matrices')->where('id', $matrix->id)->value('activation_scheduled_by_user_id'));

        if (! $scheduler instanceof User || $scheduler->status !== UserStatus::Active->value || ! $scheduler->can('edit_prices') || ! Gate::forUser($scheduler)->allows('update', $matrix)) {
            $this->giveUp($matrix, $scheduler, (string) __('price_activation_schedule.no_longer_allowed'));

            return false;
        }

        $summary = $this->diff->summary($matrix, $this->diff->previousOf($matrix));

        try {
            $this->activator->activate($matrix);
        } catch (PriceMatrixImportException $exception) {
            $this->giveUp($matrix, $scheduler, $this->problems->describe($exception, null));

            return false;
        }

        $this->audit->record('pricing', 'activated', 'Price table activated', ['price_matrix' => $matrix->code_key, 'scheduled' => true] + $summary, $matrix, $scheduler);

        return true;
    }

    private function giveUp(PriceMatrix $matrix, ?User $scheduler, string $why): void
    {
        $this->write($matrix->id, ['activate_at' => null, 'activation_scheduled_by_user_id' => null]);
        $this->audit->record('pricing', 'scheduled_activation_failed', 'Scheduled price table activation failed', ['price_matrix' => $matrix->code_key, 'reason' => $why], $matrix, $scheduler);

        if ($scheduler instanceof User) {
            $this->inbox->deliver($scheduler, new StaffNotice((string) __('price_activation_schedule.failed', ['table' => $matrix->code_key], config()->string('app.locale')), StaffNoticeLevel::Danger, $why));
        }
    }

    /**
     * Only a draft carries a schedule. The row is written directly: a schedule changes no price, so no price version moves.
     *
     * @param  array<string, mixed>  $values
     */
    private function write(int $matrixId, array $values): bool
    {
        return DB::table('price_matrices')->where('id', $matrixId)->where('status', PriceMatrixStatus::Draft->value)->update($values) > 0;
    }
}
