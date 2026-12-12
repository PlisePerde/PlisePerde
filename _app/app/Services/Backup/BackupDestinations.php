<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Enums\BackupType;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;

/**
 * Lists, writes and deletes archives on the configured destinations (BCK-03). `local` is the on-server copy below
 * `ops_backup.local_root`; every other name is a Laravel filesystem disk (offsite, Q-90). Each type has its own folder (BCK-04).
 */
final readonly class BackupDestinations
{
    public const string LOCAL = 'local';

    private const string FILE_PATTERN = '/^(?<type>db|files|full)-(?<stamp>\d{4}-\d{2}-\d{2}-\d{6})\.zip$/';

    private const string STAMP_FORMAT = 'Y-m-d-His';

    public function __construct(private BackupConfig $config) {}

    /**
     * What may be chosen as a destination: the on-server copy and every configured disk that is not reachable from the web.
     * A local or public disk is never offered: it is either this server again or open to anyone.
     *
     * @return list<string>
     */
    public static function allowed(): array
    {
        $remote = array_filter(config()->array('filesystems.disks'), static fn (mixed $disk): bool => is_array($disk) && ($disk['driver'] ?? 'local') !== 'local' && ($disk['visibility'] ?? null) !== 'public');

        return [self::LOCAL, ...array_values(array_diff(array_map(strval(...), array_keys($remote)), [self::LOCAL]))];
    }

    /**
     * The name the panel shows for a destination; an unknown filesystem disk keeps its configured name.
     */
    public static function label(string $destination): string
    {
        $key = 'backup_health.destinations.'.$destination;

        return Lang::has($key) ? (string) __($key) : $destination;
    }

    public function fileName(BackupType $type, CarbonImmutable $at): string
    {
        return $type->value.'-'.$at->utc()->format(self::STAMP_FORMAT).'.zip';
    }

    /**
     * True for a file name this application gives an archive of the type.
     */
    public function isArchiveName(BackupType $type, string $name): bool
    {
        return preg_match(self::FILE_PATTERN, $name, $match) === 1 && $match['type'] === $type->value;
    }

    public function disk(string $destination): Filesystem
    {
        if ($destination === self::LOCAL) {
            return Storage::build(['driver' => 'local', 'root' => (string) config('ops_backup.local_root'), 'throw' => true]);
        }

        return Storage::disk($destination);
    }

    /**
     * Copies a local archive to one destination as a stream.
     */
    public function put(string $destination, BackupType $type, string $name, string $localPath): void
    {
        $stream = fopen($localPath, 'rb');

        if ($stream === false) {
            throw new BackupException('The archive could not be opened for upload.');
        }

        try {
            $written = $this->disk($destination)->writeStream($type->value.'/'.$name, $stream);
        } finally {
            fclose($stream);
        }

        if ($written === false) {
            throw new BackupException('The archive could not be written to the destination "'.$destination.'".');
        }
    }

    /**
     * @return list<BackupFile> newest first
     */
    public function list(BackupType $type, ?string $destination = null): array
    {
        $files = [];

        foreach ($destination === null ? $this->config->destinations() : [$destination] as $name) {
            $disk = $this->disk($name);

            foreach ($disk->files($type->value) as $path) {
                if (! $this->isArchiveName($type, basename($path)) || preg_match(self::FILE_PATTERN, basename($path), $match) !== 1) {
                    continue;
                }

                $files[] = new BackupFile($type, $name, $path, $disk->size($path), CarbonImmutable::createFromFormat(self::STAMP_FORMAT, $match['stamp'], 'UTC') ?: CarbonImmutable::now('UTC'));
            }
        }

        usort($files, static fn (BackupFile $a, BackupFile $b): int => $b->createdAt <=> $a->createdAt);

        return $files;
    }

    public function delete(BackupFile $file): void
    {
        $this->disk($file->destination)->delete($file->path);
    }

    /**
     * Downloads an archive to a local temporary file and returns its path.
     */
    public function download(BackupFile $file, string $targetDirectory): string
    {
        $stream = $this->disk($file->destination)->readStream($file->path);

        if ($stream === null) {
            throw new BackupException('The archive could not be read from '.$file->destination.'.');
        }

        $target = $targetDirectory.'/'.basename($file->path);
        $handle = fopen($target, 'wb');

        if ($handle === false) {
            throw new BackupException('The temporary archive could not be written.');
        }

        stream_copy_to_stream($stream, $handle);
        fclose($handle);
        fclose($stream);

        return $target;
    }
}
