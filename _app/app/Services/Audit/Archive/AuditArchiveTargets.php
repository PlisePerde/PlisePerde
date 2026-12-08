<?php

declare(strict_types=1);

namespace App\Services\Audit\Archive;

use App\Services\Backup\BackupConfig;
use App\Services\Backup\BackupDestinations;
use App\Services\Backup\Drive\DriveCredentials;
use App\Services\Backup\Drive\DriveStoreFactory;
use App\Settings\BackupSettings;

/**
 * Where the audit copy may go: the offsite places of the backups. The server's own disk never counts, since whoever can change
 * the database can change a file beside it too.
 */
final readonly class AuditArchiveTargets
{
    public const string DRIVE = 'google_drive';

    public function __construct(private BackupSettings $settings, private BackupConfig $config, private BackupDestinations $destinations, private DriveStoreFactory $drives) {}

    /**
     * @return list<string> empty while nothing offsite is set up or no archive password is stored
     */
    public function names(): array
    {
        if (($this->settings->archive_password ?? '') === '') {
            return [];
        }

        $disks = array_values(array_filter($this->config->destinations(), static fn (string $name): bool => $name !== BackupDestinations::LOCAL));

        return $this->settings->drive_enabled && DriveCredentials::isConfigured($this->settings) ? [...$disks, self::DRIVE] : $disks;
    }

    /**
     * Copies one finished archive to every target; the first failure stops the run, so the segment is tried again as a whole.
     *
     * @param  list<string>  $targets
     */
    public function send(array $targets, string $localPath, string $fileName): void
    {
        foreach ($targets as $target) {
            if ($target === self::DRIVE) {
                $this->drives->make()->upload($localPath, $fileName);

                continue;
            }

            $stream = fopen($localPath, 'rb');

            if ($stream === false) {
                throw AuditArchiveException::unreadable();
            }

            try {
                if ($this->destinations->disk($target)->writeStream(config()->string('audit_archive.folder').'/'.$fileName, $stream) === false) {
                    throw AuditArchiveException::notWritten($target);
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }
    }
}
