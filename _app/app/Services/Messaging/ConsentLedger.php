<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Settings\MessagingSettings;
use Illuminate\Support\Facades\DB;

/**
 * Append-only record of commercial-message permission events (IYS-09, SMK-08). Every grant or withdrawal is a new row;
 * the latest row per recipient and channel is the current state. Every withdrawal also blocks the address until the person
 * confirms a new permission, and cancels the commercial messages still waiting for that recipient.
 */
final readonly class ConsentLedger
{
    public const string ADDRESS_RELEASED = 'address_released';

    private const string REFUSAL_REASON = 'unsubscribed';

    public function __construct(private MessagingSettings $messaging, private PendingCommercialCanceller $canceller) {}

    /**
     * @param  bool  $confirmed  the person proved the address in this step (double opt-in or their verified address), so an
     *                           earlier unsubscribe no longer blocks it (IYS-20)
     * @param  string|null  $evidencePath  the written proof of a permission a staff member records (IYS-10), with its hash
     */
    public function grant(string $recipientKey, string $channel, int $legalVersionId, string $source, ?int $userId = null, ?string $ipHash = null, bool $confirmed = false, ?string $evidencePath = null, ?string $evidenceHash = null): void
    {
        DB::transaction(function () use ($recipientKey, $channel, $legalVersionId, $source, $userId, $ipHash, $confirmed, $evidencePath, $evidenceHash): void {
            $this->write($recipientKey, $channel, 'granted', $legalVersionId, $source, $userId, $ipHash, $evidencePath, $evidenceHash);

            if ($confirmed) {
                // Only the person's own refusal is lifted; bounces, complaints and manual blocks stay.
                DB::table('suppression_list')->where('channel', $channel)->where('address_key', $recipientKey)->where('reason', self::REFUSAL_REASON)->delete();
            }
        });
    }

    public function withdraw(string $recipientKey, string $channel, int $legalVersionId, string $source, ?int $userId = null, ?string $ipHash = null): void
    {
        DB::transaction(function () use ($recipientKey, $channel, $legalVersionId, $source, $userId, $ipHash): void {
            $this->write($recipientKey, $channel, 'withdrawn', $legalVersionId, $source, $userId, $ipHash);

            // Giving up an address is not the person's refusal: a later holder of it must not inherit a block.
            if ($source !== self::ADDRESS_RELEASED) {
                $this->block($recipientKey, $channel);
            }
        });

        $this->canceller->cancel($recipientKey, $channel);
    }

    /**
     * Every refusal, whatever its source, also goes to the permanent block list (IYS-20, BLD-33).
     */
    public function block(string $recipientKey, string $channel): void
    {
        DB::table('suppression_list')->insertOrIgnore(['channel' => $channel, 'address_key' => $recipientKey, 'reason' => self::REFUSAL_REASON, 'created_at' => now()]);
    }

    private function write(string $recipientKey, string $channel, string $action, int $legalVersionId, string $source, ?int $userId, ?string $ipHash, ?string $evidencePath = null, ?string $evidenceHash = null): void
    {
        // Only the channels the İYS manages are queued (IYS-05); the others stay local.
        $iys = $this->messaging->iys_enabled && array_key_exists($channel, config()->array('iys.api.types'));

        DB::transaction(static function () use ($iys, $recipientKey, $channel, $action, $legalVersionId, $source, $userId, $ipHash, $evidencePath, $evidenceHash): void {
            $id = DB::table('consents')->insertGetId([
                'user_id' => $userId, 'recipient_key' => $recipientKey, 'channel' => $channel, 'purpose' => 'marketing', 'action' => $action,
                'legal_document_version_id' => $legalVersionId, 'source' => $source, 'source_ip_hash' => $ipHash, 'evidence_path' => $evidencePath, 'evidence_sha256' => $evidenceHash,
                'iys_sync_status' => $iys ? 'pending' : 'not_applicable', 'occurred_at' => now(),
            ]);

            if ($iys) {
                DB::table('iys_sync_jobs')->insert(['consent_id' => $id, 'direction' => 'outbound', 'status' => 'pending', 'next_attempt_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            }
        });
    }
}
