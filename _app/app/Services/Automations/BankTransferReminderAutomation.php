<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Contracts\SmsProvider;
use App\Contracts\StepAutomation;
use App\Data\Automations\AutomationStep;
use App\Exceptions\Messaging\PermanentDeliveryException;
use App\Mail\BankTransferReminderMail;
use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\ConsentPreferences;
use App\Services\Messaging\Mail\MailDispatcher;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\MessageLogWriter;
use App\Services\Messaging\QuietHours;
use App\Services\Messaging\RecipientTimezone;
use App\Services\Messaging\SmsProviders;
use App\Services\Messaging\SmsSender;
use App\Settings\AutomationSettings;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Reminds customers whose bank transfer has not arrived (OTM-50…53). The series is `automations.bank_transfer_reminder_offsets_hours`
 * (hours after the order). Only the latest due reminder per channel goes out; a customer who said "I paid" (transfer_received) or whose
 * order is no longer unpaid gets none. A reminder is transactional; an SMS that would land in the quiet hours is pulled to the last
 * minute before them, never pushed past the deadline (OTM-53).
 */
final readonly class BankTransferReminderAutomation implements StepAutomation
{
    private const string KEY = 'bank_transfer_reminder';

    private const int BATCH = 200;

    public function __construct(
        private AutomationEngine $engine,
        private AutomationSettings $settings,
        private GeneralSettings $general,
        private QuietHours $quietHours,
        private SmsProviders $sms,
        private SmsSender $smsSender,
        private ConsentPreferences $preferences,
        private MoneyFormatter $money,
        private RecipientTimezone $zones,
        private MailDispatcher $mail,
    ) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function runKey(): string
    {
        return self::KEY;
    }

    public function kind(): string
    {
        return 'transactional';
    }

    public function channels(): array
    {
        return ['email', 'sms'];
    }

    public function settingName(): string
    {
        return 'bank_transfer_reminder';
    }

    public function templateKey(): string
    {
        return 'bank_transfer_reminder';
    }

    public function run(CarbonImmutable $now): int
    {
        return $this->engine->run($this, $now);
    }

    public function dueSteps(CarbonImmutable $now): iterable
    {
        $offsets = $this->offsets();

        if ($offsets === []) {
            return;
        }

        // Every open transfer is visited, a batch at a time with its contact in the same query: a fixed first batch would starve newer orders.
        $rows = DB::table('bank_transfer_payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')->leftJoin('order_contacts as c', 'c.order_id', '=', 'o.id')
            ->where('p.status', 'awaiting_transfer')->where('p.expires_at', '>', $now)->where('o.status', 'pending_payment')
            ->select('p.id as payment_id', 'o.id as order_id', 'o.public_id', 'o.locale', 'o.user_id', 'o.created_at as order_created_at', 'p.expires_at', 'c.email as contact_email', 'c.phone as contact_phone')
            ->lazyById(self::BATCH, 'p.id', 'payment_id');

        foreach ($rows as $row) {
            $contact = (object) ['email' => $row->contact_email, 'phone' => $row->contact_phone];

            foreach ($this->channelsOf($contact) as $channel => $recipient) {
                $step = $this->latestDue($row, $channel, (string) $recipient, $offsets, $now);

                if ($step instanceof AutomationStep) {
                    yield $step;
                }
            }
        }
    }

    public function stillApplies(AutomationStep $step): bool
    {
        return DB::table('bank_transfer_payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')
            ->where('o.id', $step->orderId)->where('p.status', 'awaiting_transfer')->where('o.status', 'pending_payment')->exists();
    }

    public function deliver(AutomationStep $step): void
    {
        $order = Order::query()->findOrFail($step->orderId);
        $payment = DB::table('bank_transfer_payments')->where('order_id', $order->id)->orderByDesc('id')->first();

        if (! $payment instanceof stdClass) {
            throw new PermanentDeliveryException('The order has no bank transfer payment');
        }

        if ($step->channel === 'email') {
            $mailable = new BankTransferReminderMail($order, ['bank_name' => (string) $payment->bank_name_snapshot, 'account_holder' => (string) $payment->account_holder_snapshot, 'iban' => (string) $payment->iban_snapshot]);

            if (! $this->mail->send($step->recipient, MessageKey::tag($mailable, $step->dedupeKey))) {
                throw new PermanentDeliveryException('The e-mail gate held the reminder back');
            }

            return;
        }

        $this->smsSender->send('bank_transfer_reminder', $step->locale, $step->recipient, [
            'brand' => $this->general->brand_name,
            'number' => $order->order_number,
            'amount' => $this->money->format(Money::ofMinor($order->total_minor, $order->currency_code, $order->currency_exponent), $step->locale),
            'iban' => (string) $payment->iban_snapshot,
            'due' => $order->payment_due_at === null ? '' : app(ShopClock::class)->deadline($order->payment_due_at, $step->locale),
        ], $order->id, $step->dedupeKey, $step->timezone);
    }

    /**
     * The "remind" button of the bank transfer screen: the reminder e-mail now, at most once an hour for one transfer.
     *
     * @return bool false when the transfer no longer waits, has no address, or was reminded this hour
     */
    public function remindNow(int $paymentId): bool
    {
        $payment = DB::table('bank_transfer_payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')->leftJoin('order_contacts as c', 'c.order_id', '=', 'o.id')
            ->where('p.id', $paymentId)->where('p.status', 'awaiting_transfer')->where('p.expires_at', '>', now())->where('o.status', 'pending_payment')
            ->first(['o.id as order_id', 'o.public_id', 'c.email', 'p.bank_name_snapshot', 'p.account_holder_snapshot', 'p.iban_snapshot']);

        if (! $payment instanceof stdClass || ! is_string($payment->email) || $payment->email === '') {
            return false;
        }

        // At most one reminder by hand within the cooldown, whoever asks (OTM-50); a message that did not leave frees it again.
        $lock = 'bank-transfer-reminder:'.$paymentId;

        if (! Cache::add($lock, true, now()->addHours(config()->integer('bank_transfer.manual_reminder_cooldown_hours')))) {
            return false;
        }

        $key = MessageKey::of(self::KEY, 'order', (string) $payment->public_id, 'manual-'.now()->format('YmdH'), 'mail');
        $mailable = new BankTransferReminderMail(Order::query()->findOrFail((int) $payment->order_id), ['bank_name' => (string) $payment->bank_name_snapshot, 'account_holder' => (string) $payment->account_holder_snapshot, 'iban' => (string) $payment->iban_snapshot]);
        $sent = ! app(MessageLogWriter::class)->alreadySent($key) && app(MailDispatcher::class)->send($payment->email, MessageKey::tag($mailable, $key));

        if (! $sent) {
            Cache::forget($lock);
        }

        return $sent;
    }

    /**
     * @return array<string, string> channel => address or E.164 number
     */
    private function channelsOf(?stdClass $contact): array
    {
        $channels = [];

        if ($contact instanceof stdClass && is_string($contact->email) && $contact->email !== '') {
            $channels['email'] = $contact->email;
        }

        $phone = $contact instanceof stdClass ? $this->preferences->recipientKey('sms', is_string($contact->phone) ? $contact->phone : null) : null;

        if ($phone !== null && $this->sms->active() instanceof SmsProvider) {
            $channels['sms'] = $phone;
        }

        return $channels;
    }

    /**
     * @param  list<int>  $offsets
     */
    private function latestDue(stdClass $row, string $channel, string $recipient, array $offsets, CarbonImmutable $now): ?AutomationStep
    {
        $placed = CarbonImmutable::parse((string) $row->order_created_at, 'UTC');
        $deadline = CarbonImmutable::parse((string) $row->expires_at, 'UTC');
        $latest = null;
        $zone = $this->zones->forOrder((int) $row->order_id, $row->user_id === null ? null : (int) $row->user_id);

        foreach ($offsets as $index => $hours) {
            $dueAt = $placed->addHours($hours);

            if ($channel === 'sms') {
                $dueAt = $this->quietHours->lastMomentBefore($dueAt->setTimezone($zone), config()->integer('automations.bank_transfer_reminder_scan_minutes'))->setTimezone('UTC');
            }

            if ($dueAt->lessThanOrEqualTo($now) && $dueAt->lessThan($deadline)) {
                $latest = $index + 1;
            }
        }

        if ($latest === null) {
            return null;
        }

        $code = $channel === 'email' ? 'mail' : 'sms';
        $recipientKey = $channel === 'email' ? $this->preferences->recipientKey('email', $recipient) : $recipient;

        return new AutomationStep(
            dedupeKey: self::KEY.':order:'.$row->public_id.':'.$latest.':'.$code,
            stepNo: $latest,
            channel: $channel,
            templateKey: self::KEY,
            recipient: $recipient,
            recipientKey: (string) $recipientKey,
            locale: (string) $row->locale,
            subjectKey: 'order:'.$row->public_id,
            orderId: (int) $row->order_id,
            userId: $row->user_id === null ? null : (int) $row->user_id,
            timezone: $zone,
        );
    }

    /**
     * @return list<int> ascending, positive hours
     */
    private function offsets(): array
    {
        $configured = $this->settings->bank_transfer_reminder_offsets_hours;
        $hours = array_values(array_filter(array_map(intval(...), $configured === null || $configured === [] ? config()->array('automations.bank_transfer_reminder_offsets_hours_fallback') : $configured), static fn (int $hour): bool => $hour > 0));
        sort($hours);

        return $hours;
    }
}
