<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Contracts\DriveStore;
use App\Services\Backup\BackupException;
use App\Settings\BackupSettings;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Stand-in for Google Drive on a development machine and in tests: a folder on this disk (`ops_backup.drive.fake_root`).
 * It asks for the same settings as the real driver, so a missing folder id or key fails here too. Never used in production.
 */
final readonly class FakeDriveStore implements DriveStore
{
    public function __construct(private BackupSettings $settings) {}

    public function upload(string $localPath, string $name): DriveFile
    {
        File::ensureDirectoryExists($this->folder());

        if (! is_file($localPath) || ! copy($localPath, $this->folder().'/'.$name)) {
            throw new BackupException('The archive could not be copied to the fake drive.');
        }

        return new DriveFile($name, $name, (int) filesize($localPath));
    }

    public function list(): array
    {
        $names = is_dir($this->folder()) ? array_map(static fn (SplFileInfo $file): string => $file->getFilename(), File::files($this->folder())) : [];
        rsort($names);

        return array_map(fn (string $name): DriveFile => new DriveFile($name, $name, (int) filesize($this->folder().'/'.$name)), $names);
    }

    public function delete(DriveFile $file): void
    {
        File::delete($this->folder().'/'.basename($file->id));
    }

    private function folder(): string
    {
        return config()->string('ops_backup.drive.fake_root').'/'.basename(DriveCredentials::fromSettings($this->settings)->folderId);
    }
}
