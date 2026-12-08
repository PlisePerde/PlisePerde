<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Contracts\AdminLinks;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Mail\ReturnShipmentReminderMail;
use App\Models\Order;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\StaffAlerts;
use App\Settings\ReturnSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use stdClass;

/**
 * The parcel the customer never sends (§ Sınır Durumları, `returns.shipment_wait_days`): after one waiting period the customer
 * is reminded once; after a second one staff are told and may close the request, which frees its lines. Nothing happens while the
 * setting is empty.
 */
final readonly class ReturnShipmentWait
{
    private const string STAFF_PERMISSION = 'decide_return';

    public function __construct(private ReturnSettings $settings, private ReturnHistory $history, private ReturnReview $review, private StaffAlerts $alerts, private AdminLinks $links) {}

    /**
     * @return int reminders sent
     */
    public function remind(): int
    {
        $days = $this->settings->shipment_wait_days;

        if ($days === null) {
            return 0;
        }

        $sent = 0;

        foreach (DB::table('returns')->where('status', ReturnStatus::AwaitingShipment->value)->whereNull('shipment_reminded_at')->whereNull('shipment_proof_at')->orderBy('id')->get() as $return) {
            if (! $this->elapsed($this->history->reachedAt((int) $return->id, ReturnStatus::AwaitingShipment), $days)) {
                continue;
            }

            $this->send($return);
            DB::table('returns')->where('id', $return->id)->update(['shipment_reminded_at' => now(), 'updated_at' => now()]);
            $sent++;
        }

        $this->tellStaffAboutOverdue($days);

        return $sent;
    }

    public function mayClose(stdClass $return): bool
    {
        $days = $this->settings->shipment_wait_days;

        return $days !== null && $return->status === ReturnStatus::AwaitingShipment->value && $return->shipment_reminded_at !== null && $return->shipment_proof_at === null
            && now()->greaterThanOrEqualTo(CarbonImmutable::parse((string) $return->shipment_reminded_at, 'UTC')->addDays($days));
    }

    public function close(string $publicId, string $note, int $actorId): void
    {
        $return = DB::table('returns')->where('public_id', $publicId)->firstOrFail();

        if (! $this->mayClose($return) || trim($note) === '') {
            throw ReturnRequestException::notAllowed((string) $return->status, ReturnStatus::Closed->value);
        }

        $this->review->move($publicId, ReturnStatus::Closed->value, $actorId, trim($note));
    }

    private function tellStaffAboutOverdue(int $days): void
    {
        foreach (DB::table('returns as r')->join('orders as o', 'o.id', '=', 'r.order_id')->where('r.status', ReturnStatus::AwaitingShipment->value)->whereNotNull('r.shipment_reminded_at')->get(['r.*', 'o.order_number']) as $return) {
            if ($this->mayClose($return) && Cache::add('return-overdue:'.$return->public_id, true, now()->addDays($days))) {
                $this->alerts->toHolders(self::STAFF_PERMISSION, new StaffNotice(
                    (string) __('returns_admin.overdue_title', ['number' => $return->order_number], 'tr'), StaffNoticeLevel::Warning, (string) __('returns_admin.overdue_body', [], 'tr'),
                    (string) __('returns_admin.open', [], 'tr'), $this->links->returnRequest((string) $return->public_id),
                ));
            }
        }
    }

    private function send(stdClass $return): void
    {
        $order = Order::query()->find($return->order_id);
        $email = DB::table('order_contacts')->where('order_id', $return->order_id)->value('email');

        if ($order instanceof Order && is_string($email) && $email !== '') {
            Mail::to($email)->send(MessageKey::tag(new ReturnShipmentReminderMail($order, (string) $return->return_shipping_code), MessageKey::of('return_shipment_reminder', 'return', (string) $return->public_id, (string) $return->return_shipping_code, 'mail')));
        }
    }

    private function elapsed(?CarbonImmutable $since, int $days): bool
    {
        return $since instanceof CarbonImmutable && now()->greaterThanOrEqualTo($since->addDays($days));
    }
}
