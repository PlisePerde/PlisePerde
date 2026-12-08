<?php

declare(strict_types=1);

namespace App\Services\Audit\Archive;

use stdClass;

/**
 * The one canonical text of audit entries and the digests over it. The columns are listed, so a column added later does not
 * change the digest of entries copied before.
 */
final class AuditEntryDigest
{
    public const array COLUMNS = ['id', 'public_id', 'log_name', 'description', 'subject_type', 'subject_id', 'event', 'causer_type', 'causer_id', 'attribute_changes', 'properties', 'created_at'];

    /**
     * One JSON line per entry.
     *
     * @param  iterable<stdClass>  $entries
     */
    public function content(iterable $entries): string
    {
        $lines = [];

        foreach ($entries as $entry) {
            $lines[] = json_encode(array_map(static fn (string $column): ?string => $entry->{$column} === null ? null : (string) $entry->{$column}, array_combine(self::COLUMNS, self::COLUMNS)), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return implode("\n", $lines)."\n";
    }

    public function chain(?string $previous, string $contentSha256, int $firstId, int $lastId, int $rows): string
    {
        return hash('sha256', implode('|', [$previous ?? '', $contentSha256, $firstId, $lastId, $rows]));
    }
}
