<?php

declare(strict_types=1);

namespace App\Services\Audit\Archive;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Checks the copied segments against the live audit log (DB-04): the chain of segments is unbroken and the entries of each
 * segment still say what they said when they were copied. Entries the retention task may have removed since are reported apart,
 * since they can no longer be compared. The latest chain digest printed by the command is what the offsite manifest must show.
 */
final readonly class AuditChainVerifier
{
    public function __construct(private AuditEntryDigest $digest) {}

    /**
     * @return array{segments: int, broken: list<string>, uncomparable: int, head: string|null}
     */
    public function verify(): array
    {
        $previous = null;
        $broken = [];
        $uncomparable = 0;
        $count = 0;
        $retention = now()->subDays(config()->integer('activitylog.clean_after_days'));

        foreach (DB::table('audit_archive_segments')->orderBy('last_activity_id')->lazyById(200) as $segment) {
            $count++;
            $expectedChain = $this->digest->chain($segment->previous_chain_sha256, (string) $segment->content_sha256, (int) $segment->first_activity_id, (int) $segment->last_activity_id, (int) $segment->row_count);

            if ($segment->previous_chain_sha256 !== $previous || ! hash_equals($expectedChain, (string) $segment->chain_sha256)) {
                $broken[] = $segment->public_id.': chain';
            }

            $previous = (string) $segment->chain_sha256;
            $problem = $this->compare($segment, $retention->toDateTimeString());

            if ($problem === 'pruned') {
                $uncomparable++;
            } elseif ($problem !== null) {
                $broken[] = $segment->public_id.': '.$problem;
            }
        }

        return ['segments' => $count, 'broken' => $broken, 'uncomparable' => $uncomparable, 'head' => $previous];
    }

    private function compare(stdClass $segment, string $retention): ?string
    {
        $entries = DB::table('activity_log')->where('id', '>=', $segment->first_activity_id)->where('id', '<=', $segment->last_activity_id)->orderBy('id')->get(AuditEntryDigest::COLUMNS);

        if ($entries->count() > (int) $segment->row_count) {
            return 'entries_added';
        }

        if ($entries->count() < (int) $segment->row_count) {
            // Only a segment that held entries past their retention may have lost some.
            return (string) $segment->oldest_entry_at < $retention ? 'pruned' : 'entries_removed';
        }

        return hash_equals((string) $segment->content_sha256, hash('sha256', $this->digest->content($entries))) ? null : 'entries_changed';
    }
}
