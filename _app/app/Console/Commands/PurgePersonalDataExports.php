<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\ExportLifetime;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Removes expired export files (MUS-83): nothing personal stays on disk past its time limit. Both export folders are dedicated
 * to exports (see config/privacy.php and config/exports.php), so every file in them is an export.
 */
#[Signature('privacy:purge-exports')]
#[Description('Delete personal data and accounting export files older than their lifetime')]
final class PurgePersonalDataExports extends Command
{
    public function handle(ExportLifetime $lifetime): int
    {
        $removed = 0;

        $folders = [
            ['privacy.export_disk', 'privacy.export_directory', app(ExportLifetime::class)->hours()],
            ['exports.disk', 'exports.directory', config()->integer('exports.ttl_hours')],
        ];

        foreach ($folders as [$diskName, $directory, $hours]) {
            $disk = Storage::disk(config()->string($diskName));
            $limit = now()->subHours($hours)->getTimestamp();

            foreach ($disk->allFiles(config()->string($directory)) as $file) {
                if ($disk->lastModified($file) < $limit) {
                    $disk->delete($file);
                    $removed++;
                }
            }
        }

        $this->components->info("Removed {$removed} expired export file(s).");

        return self::SUCCESS;
    }
}
