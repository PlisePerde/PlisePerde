<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Services\Messaging\StaffRecordedConsent;
use App\Services\Privacy\Retention\RetentionPeriods;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Ends the proof of commercial-message consents once the retention period has passed (IYS-23, RET-03). Only a recipient and
 * channel whose last event is a withdrawal, and whose last event is older than the consent proof period, are
 * touched; the address is replaced by a one-way marker so the ledger rows stay countable but no longer name anyone. Nothing is purged until the
 * period is set or counsel confirmed the default one (RET-02, Q-14).
 */
final readonly class ConsentProofPurger
{
    public const string MARKER_PREFIX = 'purged:';

    public function __construct(private RetentionPeriods $periods) {}

    /**
     * @return int ledger rows anonymised
     */
    public function purge(): int
    {
        if (! $this->periods->isSet('consent_proof_retention_years') && ! $this->periods->confirmed()) {
            return 0;
        }

        $years = $this->periods->get('consent_proof_retention_years');

        $cutoff = now()->subYears($years)->toDateTimeString();
        $rows = 0;
        $after = 0;

        // Keyset paging on the newest row id of each group: the updates below change the very keys the groups are read by.
        while (true) {
            $groups = DB::table('consents')
                ->where('recipient_key', 'not like', self::MARKER_PREFIX.'%')
                ->select('recipient_key', 'channel')
                ->selectRaw('max(id) as last_id')
                ->groupBy('recipient_key', 'channel')
                ->havingRaw('max(occurred_at) < ?', [$cutoff])
                ->havingRaw('max(id) > ?', [$after])
                ->orderBy('last_id')
                ->limit(config()->integer('ops.prune.batch_size'))
                ->get();

            if ($groups->isEmpty()) {
                break;
            }

            foreach ($groups as $group) {
                $after = max($after, (int) $group->last_id);

                if (DB::table('consents')->where('id', $group->last_id)->value('action') !== 'withdrawn') {
                    continue;
                }

                $this->deleteEvidence((string) $group->recipient_key, (string) $group->channel);

                $rows += DB::table('consents')->where('recipient_key', $group->recipient_key)->where('channel', $group->channel)->update([
                    'recipient_key' => self::MARKER_PREFIX.hash_hmac('sha256', $group->recipient_key.'|'.$group->channel, config()->string('app.key')),
                    'user_id' => null,
                    'source_ip_hash' => null,
                    'evidence_path' => null,
                ]);
            }
        }

        return $rows;
    }

    /**
     * A proof file recorded by staff (IYS-10) names the person, so it ends with the proof itself; its hash stays on the row.
     */
    private function deleteEvidence(string $recipientKey, string $channel): void
    {
        $paths = DB::table('consents')->where('recipient_key', $recipientKey)->where('channel', $channel)->whereNotNull('evidence_path')->pluck('evidence_path')->all();

        Storage::disk(StaffRecordedConsent::EVIDENCE_DISK)->delete($paths);
    }
}
