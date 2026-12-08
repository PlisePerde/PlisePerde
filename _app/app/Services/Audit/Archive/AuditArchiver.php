<?php

declare(strict_types=1);

namespace App\Services\Audit\Archive;

use App\Services\Backup\Archive\ArchiveWriter;
use App\Services\Backup\BackupConfig;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use stdClass;

/**
 * Copies the audit entries not yet copied to the offsite places, segment by segment: each segment is an encrypted zip with the
 * entries and a manifest that chains it to the one before (DB-04, ADR 0321). A segment is recorded only once every place holds
 * it.
 */
final readonly class AuditArchiver
{
    public function __construct(private AuditArchiveTargets $targets, private AuditEntryDigest $digest, private BackupConfig $config) {}

    /**
     * @return int|null segments written; null while no offsite place is set up (nothing happens)
     */
    public function run(): ?int
    {
        $targets = $this->targets->names();

        if ($targets === []) {
            return null;
        }

        $written = 0;

        while ($written < config()->integer('audit_archive.segments_per_run') && $this->writeNext($targets)) {
            $written++;
        }

        return $written;
    }

    /**
     * @param  list<string>  $targets
     */
    private function writeNext(array $targets): bool
    {
        $previous = DB::table('audit_archive_segments')->orderByDesc('last_activity_id')->first(['last_activity_id', 'chain_sha256']);
        $after = (int) ($previous->last_activity_id ?? 0);
        // The range ends at the newest entry old enough; every entry up to it belongs to it, so none is left behind.
        $until = (int) DB::table('activity_log')->where('id', '>', $after)->where('created_at', '<=', now()->subMinutes(config()->integer('audit_archive.lag_minutes')))->max('id');

        if ($until === 0) {
            return false;
        }

        $entries = DB::table('activity_log')->where('id', '>', $after)->where('id', '<=', $until)->orderBy('id')->limit(config()->integer('audit_archive.segment_rows'))->get(AuditEntryDigest::COLUMNS);
        $content = $this->digest->content($entries);
        /** @var stdClass $first */
        $first = $entries->first();
        /** @var stdClass $last */
        $last = $entries->last();
        $publicId = Str::upper((string) Str::ulid());
        $contentSha = hash('sha256', $content);
        $chain = $this->digest->chain($previous->chain_sha256 ?? null, $contentSha, (int) $first->id, (int) $last->id, $entries->count());
        $manifest = ['format' => 1, 'segment' => $publicId, 'first_activity_id' => (int) $first->id, 'last_activity_id' => (int) $last->id, 'row_count' => $entries->count(),
            'content_sha256' => $contentSha, 'previous_chain_sha256' => $previous->chain_sha256 ?? null, 'chain_sha256' => $chain, 'created_at' => now()->utc()->toIso8601String()];
        $fileName = 'audit-'.now()->utc()->format('Y-m-d-His').'-'.$publicId.'.zip';

        $this->deliver($targets, $fileName, $content, json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

        DB::table('audit_archive_segments')->insert(['public_id' => $publicId, 'first_activity_id' => (int) $first->id, 'last_activity_id' => (int) $last->id, 'row_count' => $entries->count(),
            'oldest_entry_at' => (string) $entries->min('created_at'), 'content_sha256' => $contentSha, 'previous_chain_sha256' => $previous->chain_sha256 ?? null, 'chain_sha256' => $chain,
            'destinations' => Str::limit(implode(',', $targets), 250, ''), 'file_name' => $fileName, 'created_at' => now()]);

        return true;
    }

    /**
     * @param  list<string>  $targets
     */
    private function deliver(array $targets, string $fileName, string $content, string $manifest): void
    {
        $folder = config()->string('ops_backup.temp_path');
        File::ensureDirectoryExists($folder, 0700);
        $path = $folder.'/'.$fileName;

        try {
            $archive = new ArchiveWriter($path, $this->config->archivePassword());
            $archive->addString('entries.jsonl', $content);
            $archive->addString(ArchiveWriter::MANIFEST, $manifest);
            $archive->close();
            $this->targets->send($targets, $path, $fileName);
        } finally {
            File::delete($path);
        }
    }
}
