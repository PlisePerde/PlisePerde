<?php

declare(strict_types=1);

namespace App\Services\Customers\Dashboard;

use App\Enums\AppointmentStatus;
use App\Enums\BankTransferStatus;
use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Enums\ServiceRequestStatus;
use App\Filament\Customer\Pages\Appointments;
use App\Filament\Customer\Pages\Returns;
use App\Filament\Customer\Pages\Reviews;
use App\Filament\Customer\Pages\ServiceRequests;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Reviews\RefundedLines;
use App\Services\Routing\StorePages;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Things the member can or must do next, most urgent first (payment before everything else). Each query is scoped to the
 * member (CP-06) and answered with one statement, so the overview costs a fixed number of queries.
 */
final readonly class PendingActions
{
    public function __construct(private StorePages $pages, private ShopClock $clock) {}

    /**
     * @return list<array{key: string, tone: string, title: string, detail: string|null, url: string, label: string}>
     */
    public function for(User $user): array
    {
        return array_values(array_filter([
            ...$this->bankTransfers($user),
            $this->nextAppointment($user),
            $this->count('reviews', $this->reviewableLines($user), Reviews::getUrl(), 'info'),
            $this->count('returns', $this->openReturns($user), Returns::getUrl(), 'info'),
            $this->count('service_requests', $this->openServiceRequests($user), ServiceRequests::getUrl(), 'info'),
        ]));
    }

    /**
     * @return list<array{key: string, tone: string, title: string, detail: string|null, url: string, label: string}>
     */
    private function bankTransfers(User $user): array
    {
        $rows = DB::table('bank_transfer_payments as p')
            ->join('orders as o', 'o.id', '=', 'p.order_id')
            ->where('o.user_id', $user->id)
            ->where('o.status', OrderStatus::PendingPayment->value)
            ->whereIn('p.status', [BankTransferStatus::AwaitingTransfer->value, BankTransferStatus::TransferReceived->value])
            ->orderBy('p.expires_at')
            ->get(['o.order_number', 'o.public_id', 'p.expires_at']);

        return array_values($rows->map(fn (object $row): array => [
            'key' => 'bank_transfer',
            'tone' => 'warning',
            'title' => (string) __('account_dashboard.actions.bank_transfer.title', ['number' => $row->order_number]),
            'detail' => (string) __('account_dashboard.actions.bank_transfer.detail', ['date' => $this->clock->longDateTime(Carbon::parse((string) $row->expires_at, 'UTC'))]),
            'url' => $this->pages->url('order.thanks', ['publicId' => $row->public_id]),
            'label' => (string) __('account_dashboard.actions.bank_transfer.label'),
        ])->all());
    }

    /**
     * @return array{key: string, tone: string, title: string, detail: string|null, url: string, label: string}|null
     */
    private function nextAppointment(User $user): ?array
    {
        $appointment = Appointment::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [AppointmentStatus::Requested->value, AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value])
            ->where(static function ($query): void {
                $query->where('scheduled_start_at', '>=', now())->orWhere(static function ($inner): void {
                    $inner->whereNull('scheduled_start_at')->where('preferred_date', '>=', now()->toDateString());
                });
            })
            ->orderByRaw('COALESCE(scheduled_start_at, preferred_date)')
            ->first();

        if (! $appointment instanceof Appointment) {
            return null;
        }

        // A requested day has no time of day and is not a moment: it is written as it is, never moved between time zones.
        $when = $appointment->scheduled_start_at !== null
            ? $this->clock->longDateTime($appointment->scheduled_start_at)
            : $appointment->preferred_date?->copy()->settings(['locale' => app()->getLocale()])->isoFormat('LL');

        return [
            'key' => 'appointment',
            'tone' => 'info',
            'title' => (string) __('account_dashboard.actions.appointment.title', ['kind' => (string) __('mail.appointment.kind.'.$appointment->kind)]),
            'detail' => $when === null ? null : (string) __('account_dashboard.actions.appointment.detail', ['date' => $when, 'status' => (string) __('appointment_statuses.'.$appointment->status)]),
            'url' => Appointments::getUrl(),
            'label' => (string) __('account_dashboard.actions.appointment.label'),
        ];
    }

    private function reviewableLines(User $user): int
    {
        return RefundedLines::except(DB::table('order_items as i')
            ->join('orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.user_id', $user->id)
            ->whereIn('o.status', [OrderStatus::Delivered->value, OrderStatus::Completed->value])
            ->whereNotExists(static function ($query): void {
                $query->select(DB::raw(1))->from('reviews')->whereColumn('reviews.order_item_id', 'i.id');
            }))
            ->count();
    }

    private function openReturns(User $user): int
    {
        return DB::table('returns as r')->join('orders as o', 'o.id', '=', 'r.order_id')->where('o.user_id', $user->id)->whereNotIn('r.status', ReturnStatus::finishedValues())->count();
    }

    private function openServiceRequests(User $user): int
    {
        return DB::table('service_requests')->where('user_id', $user->id)->whereNotIn('status', ServiceRequestStatus::finishedValues())->count();
    }

    /**
     * @return array{key: string, tone: string, title: string, detail: string|null, url: string, label: string}|null
     */
    private function count(string $key, int $count, string $url, string $tone): ?array
    {
        if ($count === 0) {
            return null;
        }

        return [
            'key' => $key,
            'tone' => $tone,
            'title' => trans_choice('account_dashboard.actions.'.$key.'.title', $count, ['count' => $count]),
            'detail' => (string) __('account_dashboard.actions.'.$key.'.detail'),
            'url' => $url,
            'label' => (string) __('account_dashboard.actions.'.$key.'.label'),
        ];
    }
}
