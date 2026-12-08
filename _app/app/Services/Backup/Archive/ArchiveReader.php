<?php

declare(strict_types=1);

namespace App\Services\Backup\Archive;

use App\Services\Backup\BackupException;
use ZipArchive;

/**
 * Opens an encrypted archive and verifies it before anything is restored (BCK-12): readable with the password,
 * manifest present, dump checksum matches and the dump header is readable.
 */
final readonly class ArchiveReader
{
    private ZipArchive $zip;

    public function __construct(string $path, string $password)
    {
        $this->zip = new ZipArchive;

        if ($this->zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new BackupException('The archive could not be opened.');
        }

        $this->zip->setPassword($password);
    }

    /**
     * @return array<string, mixed>
     */
    public function manifest(): array
    {
        $json = $this->zip->getFromName(ArchiveWriter::MANIFEST);

        if ($json === false) {
            throw new BackupException('The manifest could not be read (wrong password or damaged archive).');
        }

        $manifest = json_decode($json, true);

        if (! is_array($manifest)) {
            throw new BackupException('The manifest is not valid JSON.');
        }

        return $manifest;
    }

    public function hasEntry(string $entry): bool
    {
        return $this->zip->locateName($entry) !== false;
    }

    /**
     * Extracts the dump to `$targetPath` after checking its checksum and header; returns the first line of the dump.
     */
    public function extractVerifiedDump(string $targetPath): string
    {
        $manifest = $this->manifest();
        $stream = $this->zip->getStream(ArchiveWriter::DUMP);

        if ($stream === false) {
            throw new BackupException('The archive holds no database dump.');
        }

        $target = fopen($targetPath, 'wb');

        if ($target === false) {
            throw new BackupException('The dump could not be extracted.');
        }

        stream_copy_to_stream($stream, $target);
        fclose($stream);
        fclose($target);

        if (hash_file('sha256', $targetPath) !== ($manifest['database_sha256'] ?? null)) {
            throw new BackupException('The dump checksum does not match the manifest.');
        }

        $handle = fopen($targetPath, 'rb');
        $header = $handle === false ? false : fgets($handle);

        if ($handle !== false) {
            fclose($handle);
        }

        if ($header === false || trim($header) === '') {
            throw new BackupException('The dump header could not be read.');
        }

        return trim($header);
    }

    /**
     * Extracts the file entries below `$targetDirectory` and returns how many were written. Entry names that would leave
     * the directory are refused.
     */
    public function extractFiles(string $targetDirectory): int
    {
        $count = 0;

        for ($index = 0; $index < $this->zip->numFiles; $index++) {
            $entry = (string) $this->zip->getNameIndex($index);

            if (! str_starts_with($entry, ArchiveWriter::FILES_PREFIX) || str_ends_with($entry, '/')) {
                continue;
            }

            if (in_array('..', explode('/', $entry), true) || ! $this->zip->extractTo($targetDirectory, $entry)) {
                throw new BackupException('A file entry could not be extracted from the archive.');
            }

            $count++;
        }

        return $count;
    }

    public function close(): void
    {
        $this->zip->close();
    }
}
