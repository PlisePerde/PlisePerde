<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Data\Messaging\GateDecision;
use App\Enums\MessageLogStatus;
use App\Settings\GeneralSettings;
use App\Settings\MessagingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The single place that decides whether a message may leave (docs/03-domain/notifications.md, docs/08-legal/iys.md):
 * channel switch → block list → permission (latest consent row, İYS-confirmed when İYS is on) → quiet hours (deferred, never dropped)
 * → daily cap. Transactional messages are only stopped by a hard bounce or an invalid number (IYS-02).
 */
final readonly class ConsentGate
{
    private const array QUIET_CHANNELS = ['sms', 'whatsapp'];

    public function __construct(private MessagingSettings $messaging, private GeneralSettings $general, private QuietHours $quietHours, private OutboundChannels $channels, private RecipientTimezone $recipients) {}

    public function commercial(string $channel, string $recipientKey, ?CarbonImmutable $now = null, ?string $timezone = null): GateDecision
    {
        if (! $this->channels->isOpen($channel)) {
            return GateDecision::deny(OutboundChannels::CLOSED);
        }

        // Live commercial messages go only through the İYS: without the sync switched on nothing leaves a production shop (IYS-12, IYS-14).
        if (app()->isProduction() && ! $this->messaging->iys_enabled) {
            return GateDecision::deny('iys_disabled');
        }

        // IYS-05: until a lawyer confirms WhatsApp falls under the İYS "MESAJ" scope, no commercial WhatsApp message leaves (Q-113).
        if ($channel === 'whatsapp' && ! config()->boolean('whatsapp.commercial_confirmed')) {
            return GateDecision::deny('whatsapp_commercial_unconfirmed');
        }

        if (DB::table('suppression_list')->where('channel', $channel)->where('address_key', $recipientKey)->exists()) {
            return GateDecision::deny('suppressed');
        }

        $consent = $this->latestConsent($recipientKey, $channel);

        if (! $consent instanceof stdClass || $consent->action !== 'granted' || ! $this->confirmedByIys($recipientKey, $channel, $consent)) {
            return GateDecision::deny('no_consent');
        }

        $local = $this->localTime($channel, $recipientKey, $now, $timezone);
        $deferred = $this->quietDeferral($channel, $local);

        if ($deferred instanceof GateDecision) {
            return $deferred;
        }

        $cap = $this->messaging->daily_automated_message_cap;

        if ($cap !== null && $this->sentToday($recipientKey, $local) >= $cap) {
            return GateDecision::deny('frequency_cap');
        }

        return GateDecision::send();
    }

    /**
     * Transactional messages need no permission (IYS-02). They stop on a closed channel and a dead address, and an SMS or
     * WhatsApp one waits for the end of the quiet hours (BLD-36); one-time codes never pass through here.
     */
    public function transactional(string $channel, string $recipientKey, ?CarbonImmutable $now = null, ?string $timezone = null): GateDecision
    {
        if (! $this->channels->isOpen($channel)) {
            return GateDecision::deny(OutboundChannels::CLOSED);
        }

        $blocked = DB::table('suppression_list')->where('channel', $channel)->where('address_key', $recipientKey)->whereIn('reason', ['hard_bounce', 'invalid_number'])->exists();

        if ($blocked) {
            return GateDecision::deny('suppressed');
        }

        return $this->quietDeferral($channel, $this->localTime($channel, $recipientKey, $now, $timezone)) ?? GateDecision::send();
    }

    /**
     * The person closed this channel for the optional messages: an unsubscribe, a complaint, a dead address, or a
     * withdrawn permission. Messages that need no permission but can be stopped (review invitation, YRM-37) ask this.
     */
    public function hasOptedOut(string $channel, string $recipientKey): bool
    {
        if (DB::table('suppression_list')->where('channel', $channel)->where('address_key', $recipientKey)->exists()) {
            return true;
        }

        return DB::table('consents')->where('recipient_key', $recipientKey)->where('channel', $channel)->where('purpose', 'marketing')
            ->orderByDesc('occurred_at')->orderByDesc('id')->value('action') === 'withdrawn';
    }

    /**
     * The quiet hours of a text or WhatsApp message are the recipient's own, read from the phone number; everything else
     * runs on the shop's clock.
     */
    private function localTime(string $channel, string $recipientKey, ?CarbonImmutable $now, ?string $timezone): CarbonImmutable
    {
        $zone = $timezone ?? (in_array($channel, self::QUIET_CHANNELS, true) ? $this->recipients->forPhone($recipientKey, $this->general->timezone) : $this->general->timezone);

        return ($now ?? CarbonImmutable::now())->setTimezone($zone);
    }

    private function quietDeferral(string $channel, CarbonImmutable $local): ?GateDecision
    {
        if (! in_array($channel, self::QUIET_CHANNELS, true)) {
            return null;
        }

        $resume = $this->quietHours->endIfInside($local);

        return $resume instanceof CarbonImmutable ? GateDecision::deferTo($resume->setTimezone('UTC')) : null;
    }

    /**
     * With the İYS on, a grant counts only once the İYS has it (IYS-14). A commercial WhatsApp message needs the "MESAJ"
     * (SMS) permission of the same number, because the İYS knows no WhatsApp type (IYS-05).
     */
    private function confirmedByIys(string $recipientKey, string $channel, stdClass $consent): bool
    {
        if (! $this->messaging->iys_enabled) {
            return true;
        }

        if ($channel === 'whatsapp') {
            $consent = $this->latestConsent($recipientKey, 'sms');

            if (! $consent instanceof stdClass || $consent->action !== 'granted') {
                return false;
            }
        }

        return $consent->iys_sync_status === 'synced';
    }

    private function latestConsent(string $recipientKey, string $channel): ?stdClass
    {
        return DB::table('consents')->where('recipient_key', $recipientKey)->where('channel', $channel)->where('purpose', 'marketing')->orderByDesc('occurred_at')->orderByDesc('id')->first();
    }

    private function sentToday(string $recipientKey, CarbonImmutable $local): int
    {
        return DB::table('message_logs')->where('recipient_key', $recipientKey)->where('purpose', 'commercial')
            ->where('queued_at', '>=', $local->startOfDay()->setTimezone('UTC'))->whereNotIn('status', MessageLogStatus::notSentValues())->count();
    }
}
