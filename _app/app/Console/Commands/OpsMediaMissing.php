<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('ops:media-missing {--limit=200 : How many missing files to list}')]
#[Description('List media records whose original file is not on its disk (after a file restore, backups-restore.md section 7.3)')]
final class OpsMediaMissing extends Command
{
    private const int CHUNK = 500;

    public function handle(): int
    {
        $limit = max(0, (int) $this->option('limit'));
        $checked = 0;
        $missing = 0;

        Media::query()->orderBy('id')->chunkById(self::CHUNK, function ($records) use (&$checked, &$missing, $limit): void {
            foreach ($records as $media) {
                $checked++;

                if (Storage::disk($media->disk)->exists($media->getPathRelativeToRoot())) {
                    continue;
                }

                if (++$missing <= $limit) {
                    $this->line($media->disk.': '.$media->getPathRelativeToRoot());
                }
            }
        });

        if ($missing === 0) {
            $this->components->info('All '.$checked.' media file(s) are present.');

            return self::SUCCESS;
        }

        $this->components->error($missing.' of '.$checked.' media file(s) are missing.');

        return self::FAILURE;
    }
}
