<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\ReturnReason;
use App\Enums\ReturnStatus;
use App\Enums\StaffRole;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Payments\CapturedPayments;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The statutory refund deadlines: of a withdrawal (`legal.periods.withdrawal_refund_days` from the notice, MSF-15), watched while
 * no refund is recorded, and of an order the shop told the buyer it cannot perform (`legal.periods.stockout_refund_days` from
 * that notice, contract 6.6), watched while collected money is still held. The staff who pay refunds are warned from
 * `legal.refund_warning_days` before the deadline and every day after it. One notice per case and day.
 */
final readonly class RefundDeadlines
{
    private const string PERMISSION = 'process_refund';

    public function __construct(private StaffInbox $inbox, private ShopClock $clock, private CapturedPayments $captured) {}

    public function deadlineOf(CarbonImmutable $requestedAt): CarbonImmutable
    {
        return $requestedAt->addDays(config()->integer('legal.periods.withdrawal_refund_days'));
    }

    /**
     * Calendar days left, in the shop's time zone, to refund a withdrawal that is still open and unpaid; negative once late.
     * Null for every other return.
     */
    public function daysLeftOf(string $reasonCode, string $status, ?CarbonImmutable $requestedAt, bool $refunded): ?int
    {
        if ($reasonCode !== ReturnReason::Withdrawal->value || ! $requestedAt instanceof CarbonImmutable || $refunded || in_array($status, $this->settledStatuses(), true)) {
            return null;
        }

        $zone = $this->clock->now()->getTimezone();
        $due = $this->deadlineOf($requestedAt)->setTimezone($zone)->startOfDay();

        return (int) $this->clock->now()->startOfDay()->diffInDays($due, false);
    }

    public function isDueSoon(int $daysLeft): bool
    {
        return $daysLeft <= config()->integer('legal.refund_warning_days');
    }

    /**
     * @return list<string>
     */
    private function settledStatuses(): array
    {
        return [ReturnStatus::Rejected->value, ReturnStatus::CancelledByCustomer->value, ReturnStatus::Closed->value];
    }

    public function performanceDeadlineOf(CarbonImmutable $notifiedAt): CarbonImmutable
    {
        return $notifiedAt->addDays(config()->integer('legal.periods.stockout_refund_days'));
    }

    /**
     * @return int cases announced
     */
    public function warn(): int
    {
        return $this->warnWithdrawals() + $this->warnUnperformableOrders();
    }

    private function warnUnperformableOrders(): int
    {
        $from = now()->subDays(config()->integer('legal.periods.stockout_refund_days') - config()->integer('legal.refund_warning_days'));
        $announced = 0;

        foreach (DB::table('orders')->whereNotNull('cannot_fulfil_notified_at')->where('cannot_fulfil_notified_at', '<=', $from)->orderBy('cannot_fulfil_notified_at')->get(['id', 'order_number', 'cannot_fulfil_notified_at']) as $order) {
            if ($this->captured->availableForOrder((int) $order->id) === 0 || ! Cache::add('performance-refund-deadline:'.$order->id.':'.now()->toDateString(), true, now()->addDay())) {
                continue;
            }

            $this->announce('consumer_rights_admin.performance_deadline', $this->performanceDeadlineOf(CarbonImmutable::parse((string) $order->cannot_fulfil_notified_at, 'UTC')), (string) $order->order_number);
            $announced++;
        }

        return $announced;
    }

    private function announce(string $key, CarbonImmutable $deadline, string $reference): void
    {
        $late = $deadline->isPast();
        $this->notify(new StaffNotice(
            (string) __($key.($late ? '.overdue' : '.due_soon'), ['date' => $this->clock->displayDate($deadline, 'tr'), 'reference' => $reference], 'tr'),
            $late ? StaffNoticeLevel::Danger : StaffNoticeLevel::Warning,
        ));
    }

    private function warnWithdrawals(): int
    {
        $from = now()->subDays(config()->integer('legal.periods.withdrawal_refund_days') - config()->integer('legal.refund_warning_days'));
        $open = DB::table('returns as r')->where('r.reason_code', ReturnReason::Withdrawal->value)->where('r.requested_at', '<=', $from)
            ->whereNotIn('r.status', $this->settledStatuses())
            ->whereNotExists(static fn (Builder $query): Builder => $query->from('refunds')->whereColumn('refunds.return_id', 'r.id'))
            ->join('orders as o', 'o.id', '=', 'r.order_id')->orderBy('r.requested_at')->get(['r.id', 'o.order_number', 'r.requested_at']);
        $announced = 0;

        foreach ($open as $row) {
            if (! Cache::add('refund-deadline:'.$row->id.':'.now()->toDateString(), true, now()->addDay())) {
                continue;
            }

            $this->announce('admin.returns_deadline', $this->deadlineOf(CarbonImmutable::parse((string) $row->requested_at, 'UTC')), (string) $row->order_number);
            $announced++;
        }

        return $announced;
    }

    private function notify(StaffNotice $notice): void
    {
        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $user) {
            if ($user->can(self::PERMISSION)) {
                $this->inbox->deliver($user, $notice);
            }
        }
    }
}
