<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Findings of the SEO report that somebody marked as intended, with the reason (CA-03). A finding is named by the key of its
 * report row, `{problem}|{language}|{type}|{id}`; marking it takes it out of the open count, revoking brings it back. Each
 * step is written to the audit log.
 */
final readonly class SeoFindingAcknowledgements
{
    private const int REASON_LENGTH = 500;

    /** report type => the target column of its row */
    private const array COLUMNS = ['product' => 'product_id', 'category' => 'category_id', 'page' => 'page_id', 'post' => 'post_id', 'legal' => 'legal_document_id'];

    public function __construct(private Locales $locales, private AuditLogger $audit) {}

    /**
     * @return array<string, string> finding key => reason
     */
    public function reasons(): array
    {
        $reasons = [];

        foreach (DB::table('seo_finding_acknowledgements')->get(['problem', 'locale', 'reason', ...array_values(self::COLUMNS)]) as $row) {
            foreach (self::COLUMNS as $type => $column) {
                if ($row->{$column} !== null) {
                    $reasons[implode('|', [$row->problem, $row->locale, $type, $row->{$column}])] = (string) $row->reason;
                }
            }
        }

        return $reasons;
    }

    public function acknowledge(string $key, string $reason, User $actor): void
    {
        $target = $this->target($key);
        $reason = mb_substr(trim($reason), 0, self::REASON_LENGTH);

        if ($reason === '') {
            throw new InvalidArgumentException('A reason is required.');
        }

        $written = DB::table('seo_finding_acknowledgements')->insertOrIgnore($target + ['reason' => $reason, 'acknowledged_by_user_id' => $actor->id, 'created_at' => now()]);

        if ($written > 0) {
            $this->audit->record('content', 'seo_finding_acknowledged', 'SEO finding marked as intended', ['finding' => $key, 'reason' => $reason], null, $actor);
        }
    }

    public function revoke(string $key, User $actor): void
    {
        if (DB::table('seo_finding_acknowledgements')->where($this->target($key))->delete() > 0) {
            $this->audit->record('content', 'seo_finding_revoked', 'SEO finding opened again', ['finding' => $key], null, $actor);
        }
    }

    /**
     * @return array<string, string|int>
     */
    private function target(string $key): array
    {
        $parts = explode('|', $key);

        if (count($parts) !== 4 || ! in_array($parts[0], SeoAudit::PROBLEMS, true) || ! in_array($parts[1], $this->locales->codes(), true) || ! array_key_exists($parts[2], self::COLUMNS) || ! ctype_digit($parts[3])) {
            throw new InvalidArgumentException('Unknown SEO finding.');
        }

        return ['problem' => $parts[0], 'locale' => $parts[1], self::COLUMNS[$parts[2]] => (int) $parts[3]];
    }
}
