<?php

declare(strict_types=1);

namespace App\Services\Exports;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Reports\AccountingExport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The finished queued accounting exports of one staff member: what is ready and the download of a file. A file lives in the
 * private folder of the staff member who asked for it, so nobody else can list or fetch it; the name must be one the export
 * job could have written, a personal-data dataset (the customer list) is only offered to and served to someone who holds
 * `view_personal_data` now, and every download is audited.
 */
final readonly class AccountingExportFiles
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * The staff member's ready files, newest first.
     *
     * @return list<array{name: string, expires_at: CarbonImmutable}>
     */
    public function list(User $user): array
    {
        $disk = Storage::disk(config()->string('exports.disk'));
        $modified = [];

        foreach ($disk->files($this->directory($user)) as $file) {
            if ($this->mayDownload($user, basename($file))) {
                $modified[basename($file)] = $disk->lastModified($file);
            }
        }

        arsort($modified);

        return array_map(
            static fn (string $name, int $time): array => ['name' => $name, 'expires_at' => CarbonImmutable::createFromTimestampUTC($time)->addHours(config()->integer('exports.ttl_hours'))],
            array_keys($modified),
            $modified,
        );
    }

    public function download(User $user, string $name): StreamedResponse
    {
        abort_unless($this->mayDownload($user, $name), 403);
        abort_if(in_array(explode('-', $name)[1], AccountingExport::PERSONAL_DATASETS, true) && ! $user->can('view_personal_data'), 403);

        $path = $this->directory($user).'/'.$name;
        $disk = Storage::disk(config()->string('exports.disk'));
        abort_unless($disk->exists($path), 404);
        $this->audit->record('export', 'accounting_export_downloaded', 'Queued accounting export downloaded', ['file' => $name], null, $user);

        return $disk->download($path, $name, ['Content-Type' => AccountingExport::contentType(pathinfo($name, PATHINFO_EXTENSION))]);
    }

    private function directory(User $user): string
    {
        return config()->string('exports.directory').'/'.$user->public_id;
    }

    /**
     * Whether the staff member may fetch the file of that name: an export name the job could have written, `export_data`, and
     * `view_personal_data` for a dataset that carries personal data.
     */
    private function mayDownload(User $user, string $name): bool
    {
        if (! $user->can('export_data') || $name !== basename($name)) {
            return false;
        }

        if (preg_match('/^accounting-([a-z]+)-\d{4}-\d{2}-\d{2}-\d{4}-\d{2}-\d{2}\.('.implode('|', AccountingExport::FORMATS).')$/', $name, $parts) !== 1) {
            return false;
        }

        return ! in_array($parts[1], AccountingExport::PERSONAL_DATASETS, true) || $user->can('view_personal_data');
    }
}
