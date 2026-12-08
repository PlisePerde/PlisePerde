<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Mail\ReviewInviteMail;
use App\Models\Order;
use App\Services\Database\UniqueInsert;
use App\Services\Identity\EmailKey;
use App\Services\Messaging\ConsentGate;
use App\Services\Messaging\Mail\MailDispatcher;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\NotificationTemplates;
use App\Settings\AutomationSettings;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Review invitation after delivery (docs/03-domain/automations.md OTM-41, YRM-35): once per order, `review_invite_delay_days`
 * after the delivery (ReviewInviteCandidates), only while the automation is on. The invitation's message kind decides the gate:
 * a commercial kind needs consent, a transactional one is only stopped by a bounce; the opt-out of the invitations always
 * counts (YRM-37).
 */
final readonly class ReviewInvites
{
    private const string TEMPLATE = 'review_invite';

    public function __construct(
        private AutomationSettings $settings,
        private ReviewLinks $links,
        private ReviewInviteCandidates $candidates,
        private ReviewInvitePreference $preference,
        private ConsentGate $gate,
        private NotificationTemplates $templates,
        private MailDispatcher $mail,
    ) {}

    public function run(): int
    {
        if ($this->settings->review_invite_enabled !== true) {
            return 0;
        }

        $cutoff = now()->subDays($this->settings->review_invite_delay_days);
        $sent = 0;
        $after = 0;

        do {
            $ids = $this->candidates->due($cutoff, $after);
            $sent += $this->inviteBatch($ids);
            $after = $ids === [] ? $after : max($ids);
        } while (count($ids) === ReviewInviteCandidates::BATCH);

        return $sent;
    }

    /**
     * @param  list<int>  $ids
     */
    private function inviteBatch(array $ids): int
    {
        $sent = 0;

        // The orders and their addresses of the whole batch in two queries, not two per candidate.
        $orders = Order::query()->whereIn('id', $ids)->get()->keyBy('id');
        $emails = DB::table('order_contacts')->whereIn('order_id', $ids)->pluck('email', 'order_id');

        foreach ($ids as $orderId) {
            $order = $orders->get($orderId);

            if (! $order instanceof Order) {
                continue;
            }

            $email = $emails->get($order->id);

            if (! is_string($email) || $email === '' || ! $this->mayInvite($email)) {
                continue;
            }

            $recipientKey = EmailKey::of($email);

            if ($this->gate->hasOptedOut('email', $recipientKey)) {
                continue;
            }

            if (! UniqueInsert::attempt('review_invites', ['order_id' => $order->id, 'sent_at' => now()])) {
                continue;
            }

            try {
                $mailable = new ReviewInviteMail($order->locale, $this->links->signed($order), $this->preference->optOutUrl($email, $order->locale));

                if (! $this->mail->send($email, MessageKey::tag($mailable, MessageKey::of('review_invite', 'order', $order->public_id, '1', 'mail')))) {
                    DB::table('review_invites')->where('order_id', $order->id)->delete();

                    continue;
                }
            } catch (Throwable $exception) {
                // An invite that was not sent must not stay marked as sent, and one failure must not stop the other orders of this run.
                DB::table('review_invites')->where('order_id', $order->id)->delete();
                report($exception);

                continue;
            }

            $sent++;
        }

        return $sent;
    }

    private function mayInvite(string $email): bool
    {
        if (! $this->preference->allows($email)) {
            return false;
        }

        $key = EmailKey::of($email);

        return $this->templates->kind(self::TEMPLATE) === 'commercial'
            ? $this->gate->commercial('email', $key)->allowed
            : $this->gate->transactional('email', $key)->allowed;
    }
}
