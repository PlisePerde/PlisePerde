<?php

declare(strict_types=1);

namespace App\Services\Backup\Archive;

use App\Services\Backup\BackupException;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

/**
 * Builds a zip whose every entry is AES-256 encrypted (BCK-02). `.env` is never added (BCK-09).
 */
final class ArchiveWriter
{
    public const string MANIFEST = 'manifest.json';

    public const string DUMP = 'db-dumps/dump.sql';

    public const string FILES_PREFIX = 'files/';

    private readonly ZipArchive $zip;

    /** @var list<string> */
    private array $entries = [];

    public function __construct(string $path, private readonly string $password)
    {
        $this->zip = new ZipArchive;

        if ($this->zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new BackupException('The archive could not be created.');
        }
    }

    public function addFile(string $entry, string $source): void
    {
        $this->zip->addFile($source, $entry);
        $this->entries[] = $entry;
    }

    public function addString(string $entry, string $contents): void
    {
        $this->zip->addFromString($entry, $contents);
        $this->entries[] = $entry;
    }

    /**
     * @param  list<string>  $excludes  top-level names below `$directory` to skip
     */
    public function addDirectory(string $directory, string $prefix, array $excludes = []): int
    {
        if (! is_dir($directory)) {
            return 0;
        }

        $count = 0;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            $relative = ltrim(substr($file->getPathname(), strlen($directory)), '/');

            if (! $file->isFile() || $file->isLink() || in_array(explode('/', $relative)[0], $excludes, true) || $this->isSecret(basename($relative))) {
                continue;
            }

            $this->addFile($prefix.$relative, $file->getPathname());
            $count++;
        }

        return $count;
    }

    /**
     * Files that hold secrets never enter an archive: `.env` and its copies (`.env.backup`) and the names in `ops_backup.files.secret_names`.
     */
    private function isSecret(string $name): bool
    {
        return $name === '.env' || str_starts_with($name, '.env.') || in_array($name, config()->array('ops_backup.files.secret_names'), true);
    }

    public function close(): void
    {
        foreach ($this->entries as $entry) {
            if (! $this->zip->setEncryptionName($entry, ZipArchive::EM_AES_256, $this->password)) {
                throw new BackupException('Encrypting an archive entry failed.');
            }
        }

        if (! $this->zip->close()) {
            throw new BackupException('The archive could not be written.');
        }
    }
}
